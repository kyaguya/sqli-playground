<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class InfrastructureTest extends TestCase
{
    use RefreshDatabase;

    private function compose(): array
    {
        $path = base_path('docker-compose.yml');
        $this->assertFileExists($path);

        return Yaml::parseFile($path);
    }

    public function test_docker_compose_defines_required_services_and_validation_shape(): void
    {
        $compose = $this->compose();
        $this->assertArrayHasKey('services', $compose);

        foreach (['app', 'db', 'lab_vulnerable', 'lab_vulnerable_db', 'lab_secure', 'lab_secure_db'] as $service) {
            $this->assertArrayHasKey($service, $compose['services'], "Missing service {$service}");
        }

        $this->assertFileExists(base_path('Dockerfile'));
        $this->assertFileExists(base_path('.dockerignore'));
    }

    public function test_lab_services_have_no_public_ports_and_use_internal_networks(): void
    {
        $compose = $this->compose();
        $services = $compose['services'];

        foreach (['lab_vulnerable', 'lab_vulnerable_db', 'lab_secure', 'lab_secure_db'] as $labService) {
            $this->assertArrayNotHasKey('ports', $services[$labService], "{$labService} must not expose public ports");
            $this->assertArrayNotHasKey('network_mode', $services[$labService], "{$labService} must not use host network mode");
        }

        $this->assertTrue($compose['networks']['lab_vulnerable_net']['internal'] ?? false);
        $this->assertTrue($compose['networks']['lab_secure_net']['internal'] ?? false);

        $this->assertSame(['lab_vulnerable_net'], $services['lab_vulnerable']['networks']);
        $this->assertSame(['lab_vulnerable_net'], $services['lab_vulnerable_db']['networks']);
        $this->assertSame(['lab_secure_net'], $services['lab_secure']['networks']);
        $this->assertSame(['lab_secure_net'], $services['lab_secure_db']['networks']);
    }

    public function test_lab_services_are_profiled_not_privileged_and_have_no_docker_socket_or_host_mounts(): void
    {
        $compose = $this->compose();
        $services = $compose['services'];

        foreach (['lab_vulnerable', 'lab_vulnerable_db', 'lab_secure', 'lab_secure_db'] as $labService) {
            $definition = $services[$labService];
            $this->assertArrayHasKey('profiles', $definition);
            $this->assertContains('labs', $definition['profiles']);
            $this->assertFalse((bool) ($definition['privileged'] ?? false));
            $this->assertArrayNotHasKey('devices', $definition);

            $volumes = $definition['volumes'] ?? [];
            foreach ($volumes as $volume) {
                $this->assertStringNotContainsString('docker.sock', (string) $volume);
                $this->assertStringNotContainsString(':/host', (string) $volume);
            }

            $this->assertContains('ALL', $definition['cap_drop'] ?? [], "{$labService} should drop all capabilities");
            $this->assertContains('no-new-privileges:true', $definition['security_opt'] ?? [], "{$labService} should set no-new-privileges");
        }

        foreach (['lab_vulnerable', 'lab_secure'] as $labApp) {
            $this->assertTrue((bool) ($services[$labApp]['read_only'] ?? false), "{$labApp} should use a read-only root filesystem");
        }

        $this->assertArrayNotHasKey('privileged', $services['app'] ?? []);
        $this->assertArrayNotHasKey('privileged', $services['db'] ?? []);
    }

    public function test_labs_use_separate_databases_and_credentials_from_main_application(): void
    {
        $compose = $this->compose();
        $services = $compose['services'];

        $mainDb = $services['db']['environment'];
        $vulnDb = $services['lab_vulnerable_db']['environment'];
        $secureDb = $services['lab_secure_db']['environment'];

        $this->assertNotSame($vulnDb['MYSQL_DATABASE'], $mainDb['MYSQL_DATABASE']);
        $this->assertNotSame($secureDb['MYSQL_DATABASE'], $mainDb['MYSQL_DATABASE']);
        $this->assertNotSame($vulnDb['MYSQL_DATABASE'], $secureDb['MYSQL_DATABASE']);
        $this->assertNotSame($vulnDb['MYSQL_USER'], $mainDb['MYSQL_USER']);
        $this->assertNotSame($secureDb['MYSQL_USER'], $mainDb['MYSQL_USER']);
        $this->assertNotSame($vulnDb['MYSQL_USER'], $secureDb['MYSQL_USER']);

        $this->assertFileExists(base_path('labs/vulnerable/Dockerfile'));
        $this->assertFileExists(base_path('labs/vulnerable/index.php'));
        $this->assertFileExists(base_path('labs/vulnerable/reset.php'));
        $this->assertFileExists(base_path('labs/vulnerable/init.sql'));
        $this->assertFileExists(base_path('labs/secure/Dockerfile'));
        $this->assertFileExists(base_path('labs/secure/index.php'));
        $this->assertFileExists(base_path('labs/secure/reset.php'));
        $this->assertFileExists(base_path('labs/secure/init.sql'));
        $this->assertFileExists(base_path('labs/reset-labs.sh'));
    }

    public function test_github_actions_workflow_exists_and_runs_tests(): void
    {
        $workflow = base_path('.github/workflows/tests.yml');
        $this->assertFileExists($workflow);

        $contents = file_get_contents($workflow);
        $this->assertStringContainsString('php artisan test', $contents);
        $this->assertStringContainsString('npm run build', $contents);
        $this->assertStringContainsString('mysql', strtolower($contents));
    }

    public function test_railway_container_startup_uses_dynamic_port_and_safe_validation(): void
    {
        $dockerfile = file_get_contents(base_path('Dockerfile'));
        $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

        $this->assertStringContainsString('APACHE_DOCUMENT_ROOT=/var/www/html/public', $dockerfile);
        $this->assertMatchesRegularExpression('/\bPORT=80\b/', $dockerfile);
        $this->assertStringContainsString('a2enmod rewrite', $dockerfile);
        $this->assertStringContainsString('EXPOSE 80', $dockerfile);
        $this->assertStringContainsString('ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]', $dockerfile);

        $this->assertStringContainsString('PORT="${PORT:-80}"', $entrypoint);
        $this->assertStringContainsString('ports.conf', $entrypoint);
        $this->assertStringContainsString('sites-available/000-default.conf', $entrypoint);
        $this->assertStringContainsString('<VirtualHost', $entrypoint);
        $this->assertStringContainsString('Listen', $entrypoint);
        $this->assertStringContainsString('APP_KEY', $entrypoint);
        $this->assertStringContainsString('DB_CONNECTION', $entrypoint);

        foreach (['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $variable) {
            $this->assertStringContainsString($variable, $entrypoint);
        }

        $this->assertStringContainsString('php artisan db:wait', $entrypoint);
        $this->assertStringContainsString('php artisan migrate --force', $entrypoint);
        $this->assertStringNotContainsString('migrate:fresh', $entrypoint);
        $this->assertStringNotContainsString('db:wipe', $entrypoint);
        $this->assertStringNotContainsString('db:seed', $entrypoint);
        $this->assertStringContainsString('exec apache2-foreground', $entrypoint);
    }

    public function test_health_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }
}
