@php
    $isEdit = isset($challenge);
    $action = $isEdit ? route('admin.challenges.update', $challenge) : route('admin.challenges.store');
@endphp

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="file-text" /> Challenge Content
                </div>
                <div class="card-body">
                    <p class="form-section-note">This content is shown to participants on the challenge detail page.</p>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="title" class="form-label">Title</label>
                            <input id="title" type="text" name="title" value="{{ old('title', $challenge->title ?? '') }}" class="form-control @error('title') is-invalid @enderror" required>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label for="slug" class="form-label">Slug</label>
                            <input id="slug" type="text" name="slug" value="{{ old('slug', $challenge->slug ?? '') }}" class="form-control @error('slug') is-invalid @enderror" required>
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $challenge->description ?? '') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="learning_objectives" class="form-label">Learning Objectives</label>
                            <textarea id="learning_objectives" name="learning_objectives" rows="3" class="form-control @error('learning_objectives') is-invalid @enderror">{{ old('learning_objectives', $challenge->learning_objectives ?? '') }}</textarea>
                            @error('learning_objectives')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="instructions" class="form-label">Instructions</label>
                            <textarea id="instructions" name="instructions" rows="5" class="form-control @error('instructions') is-invalid @enderror" required>{{ old('instructions', $challenge->instructions ?? '') }}</textarea>
                            @error('instructions')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="educational_explanation" class="form-label">Educational Explanation</label>
                            <textarea id="educational_explanation" name="educational_explanation" rows="3" class="form-control">{{ old('educational_explanation', $challenge->educational_explanation ?? '') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label for="defensive_explanation" class="form-label">Defensive Explanation</label>
                            <textarea id="defensive_explanation" name="defensive_explanation" rows="3" class="form-control">{{ old('defensive_explanation', $challenge->defensive_explanation ?? '') }}</textarea>
                        </div>
                        <div class="col-12 mb-0">
                            <label for="remediation_guidance" class="form-label">Remediation Guidance</label>
                            <textarea id="remediation_guidance" name="remediation_guidance" rows="3" class="form-control">{{ old('remediation_guidance', $challenge->remediation_guidance ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="layers" /> Classification &amp; Scoring
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <input id="category" type="text" name="category" value="{{ old('category', $challenge->category ?? '') }}" class="form-control @error('category') is-invalid @enderror" required>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="difficulty" class="form-label">Difficulty</label>
                        <select id="difficulty" name="difficulty" class="form-select @error('difficulty') is-invalid @enderror" required>
                            @foreach (['beginner', 'intermediate', 'advanced'] as $level)
                                <option value="{{ $level }}" @selected(old('difficulty', $challenge->difficulty ?? 'beginner') === $level)>{{ ucfirst($level) }}</option>
                            @endforeach
                        </select>
                        @error('difficulty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="points" class="form-label">Points</label>
                        <input id="points" type="number" min="1" max="1000" name="points" value="{{ old('points', $challenge->points ?? 10) }}" class="form-control @error('points') is-invalid @enderror" required>
                        @error('points')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-check mb-0">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $challenge->is_active ?? false))>
                        <label class="form-check-label" for="is_active">Published (visible to participants)</label>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="lock" /> Flag Verification
                </div>
                <div class="card-body">
                    <label for="flag" class="form-label">Expected Flag</label>
                    <input id="flag" type="text" name="flag" value="" class="form-control @error('flag') is-invalid @enderror" placeholder="{{ $isEdit ? 'Leave blank to keep current flag' : 'flag{...}' }}" autocomplete="off" spellcheck="false" @required(! $isEdit)>
                    @error('flag')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <p class="form-text mb-0 mt-2">The flag is hashed on the server. Existing flags and hashes are never displayed.</p>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">
                    <x-icon name="check" /> {{ $isEdit ? 'Save Changes' : 'Create Challenge' }}
                </button>
                <a href="{{ route('admin.challenges.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>
