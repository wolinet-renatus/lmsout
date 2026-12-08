<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method)
        @method($method)
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4>Category / Subcategory Details</h4>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-7">
                            <label for="name">Name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $category->name) }}" required data-slug-source>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group col-md-5">
                            <label for="parent_id">Parent Category (for Subcategories)</label>
                            <select id="parent_id" name="parent_id" class="form-control @error('parent_id') is-invalid @enderror">
                                <option value="">— Top-Level Category —</option>
                                @foreach($parentOptions ?? [] as $parentOpt)
                                    <option value="{{ $parentOpt->id }}" {{ (string) ($formDefaults['parent_id'] ?? '') === (string) $parentOpt->id ? 'selected' : '' }}>
                                        {{ $parentOpt->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">Select a parent to create a subcategory (syncs hierarchically to Moodle).</small>
                            @error('parent_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="slug">Slug</label>
                            <input type="text" id="slug" name="slug"
                                class="form-control @error('slug') is-invalid @enderror"
                                value="{{ old('slug', $category->slug) }}" data-slug-target
                                placeholder="auto-generated if blank">
                            @error('slug')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label for="icon">Icon Class</label>
                            <input type="text" id="icon" name="icon"
                                class="form-control @error('icon') is-invalid @enderror"
                                value="{{ old('icon', $category->icon) }}" placeholder="e.g. fas fa-cloud or fas fa-code">
                            @error('icon')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4"
                            class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h4>Sovereign Cover Image (RustFS)</h4>
                </div>
                <div class="card-body">
                    @if (!empty($category->image_url))
                        <div class="mb-2 text-center">
                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="img-fluid rounded border" style="max-height: 140px; object-fit: cover;">
                            <div class="custom-control custom-checkbox mt-2 text-left">
                                <input type="checkbox" class="custom-control-input" id="remove_image" name="remove_image" value="1">
                                <label class="custom-control-label small text-danger" for="remove_image">Remove current image</label>
                            </div>
                        </div>
                    @endif
                    <div class="form-group mb-0">
                        <input type="file" name="image" id="image" class="form-control-file @error('image') is-invalid @enderror" accept="image/*">
                        <small class="form-text text-muted">Stored on public disk &amp; mirrored to OUT RustFS (`rustfs_media`).</small>
                        @error('image')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h4>Visibility &amp; Display Order</h4>
                </div>
                <div class="card-body">
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active"
                            value="1" {{ $formDefaults['is_active'] ? 'checked' : '' }}>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                    <div class="form-group mb-0">
                        <label for="display_order">Display Order</label>
                        <input type="number" id="display_order" name="display_order" min="0"
                            class="form-control @error('display_order') is-invalid @enderror"
                            value="{{ $formDefaults['display_order'] }}">
                        <small class="form-text text-muted">Lower numbers appear first.</small>
                        @error('display_order')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            @if (!empty($category->id))
                <div class="card">
                    <div class="card-header">
                        <h4>Academic Engine Integration</h4>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="small font-weight-bold text-muted">Sync Status</span>
                            @if ($category->moodle_category_id)
                                <span class="badge badge-info"><i class="fas fa-check-circle mr-1"></i> Synced (#{{ $category->moodle_category_id }})</span>
                            @else
                                <span class="badge badge-secondary">OUT Local Master</span>
                            @endif
                        </div>
                        <small class="form-text text-muted mt-2">
                            Categories &amp; subcategories sync silently with the OUT Academic Engine whenever saved.
                        </small>
                    </div>
                </div>
            @endif

            <div class="text-right">
                <a href="{{ route('admin.course-categories.index') }}" class="btn btn-light mr-2">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
            </div>
        </div>
    </div>
</form>
