@extends('layouts.admin')

@section('title', 'Course Categories')

@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item">Course Categories</div>
    </div>
@endsection

@section('main-content')
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-primary">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Categories / Subs</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['total'] }} <small class="text-muted font-weight-normal" style="font-size:13px;">({{ $statistics['subcategories'] ?? 0 }} sub)</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-success">
                    <i class="fas fa-check"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Active</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['active'] }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-warning">
                    <i class="fas fa-pause"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Inactive</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['inactive'] }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-info">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Engine Synced</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['synced'] ?? 0 }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Course Categories</h4>
            <div class="card-header-action d-flex align-items-center" style="gap: 8px;">
                <form method="POST" action="{{ route('admin.course-categories.sync-engine') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-info">
                        <i class="fas fa-sync-alt mr-1"></i> Sync Academic Engine
                    </button>
                </form>
                <a href="{{ route('admin.course-categories.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Category
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.course-categories.index') }}" class="mb-4">
                <div class="form-row">
                    <div class="col-md-5 mb-3">
                        <label for="search" class="sr-only">Search</label>
                        <div class="input-group">
                            <input type="text" id="search" name="search" class="form-control"
                                placeholder="Search categories..." value="{{ $search }}">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="status" class="sr-only">Status</label>
                        <select class="form-control" id="status" name="status" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="parent_id" class="sr-only">Hierarchy</label>
                        <select class="form-control" id="parent_id" name="parent_id" onchange="this.form.submit()">
                            <option value="">All Levels</option>
                            <option value="root" {{ ($parentFilter ?? '') === 'root' ? 'selected' : '' }}>Top-Level Only</option>
                            <option value="sub" {{ ($parentFilter ?? '') === 'sub' ? 'selected' : '' }}>Subcategories Only</option>
                            @foreach($rootCategories ?? [] as $rootOpt)
                                <option value="{{ $rootOpt->id }}" {{ (string) ($parentFilter ?? '') === (string) $rootOpt->id ? 'selected' : '' }}>
                                    Branch: {{ $rootOpt->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1 mb-3">
                        @if ($search || $status || !empty($parentFilter))
                            <a href="{{ route('admin.course-categories.index') }}" class="btn btn-secondary btn-block" title="Clear filters">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            @if ($categories->count())
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Courses</th>
                                <th>Engine Status</th>
                                <th>Status</th>
                                <th>Order</th>
                                <th>Updated</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @if ($category->image_url)
                                                <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="rounded mr-2 border" style="width: 38px; height: 38px; object-fit: cover;">
                                            @elseif ($category->icon)
                                                <span class="mr-2 rounded bg-light border d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                                                    <i class="{{ $category->icon }} text-primary"></i>
                                                </span>
                                            @endif
                                            <div>
                                                @if ($category->parent)
                                                    <span class="badge badge-light border text-muted mr-1">
                                                        <i class="fas fa-level-up-alt fa-rotate-90 mr-1"></i>{{ $category->parent->name }}
                                                    </span>
                                                @endif
                                                <strong>{{ $category->name }}</strong>
                                                @if (($category->children_count ?? 0) > 0)
                                                    <span class="badge badge-primary ml-1">{{ $category->children_count }} sub</span>
                                                @endif
                                                @if ($category->description)
                                                    <div class="text-muted small">
                                                        {{ \Illuminate\Support\Str::limit($category->description, 80) }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><code>{{ $category->slug }}</code></td>
                                    <td>
                                        <span class="badge badge-light border">
                                            {{ ($category->courses_count ?? 0) + ($category->subcategory_courses_count ?? 0) }} courses
                                        </span>
                                    </td>
                                    <td>
                                        @if ($category->moodle_category_id)
                                            <span class="badge badge-info" title="Moodle Category #{{ $category->moodle_category_id }} · Last synced {{ $category->engine_synced_at?->diffForHumans() ?? 'recently' }}">
                                                <i class="fas fa-check-circle mr-1"></i> Synced
                                            </span>
                                        @else
                                            <span class="badge badge-light">OUT Master</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span
                                            class="badge {{ $category->is_active ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>{{ $category->display_order }}</td>
                                    <td>{{ $category->updated_at?->diffForHumans() ?? '—' }}</td>
                                    <td class="text-right">
                                        @if (!$category->parent_id)
                                            <a href="{{ route('admin.course-categories.create', ['parent_id' => $category->id]) }}"
                                                class="btn btn-sm btn-outline-info" title="Add Subcategory">
                                                <i class="fas fa-folder-plus"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.course-categories.edit', $category) }}"
                                            class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.course-categories.destroy', $category) }}"
                                            method="POST" class="d-inline"
                                            onsubmit="return confirm('Delete this category? Courses assigned to it will keep their text label.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-0">
                            Showing {{ $categories->firstItem() ?? 0 }} to {{ $categories->lastItem() ?? 0 }} of
                            {{ $categories->total() }} categories
                        </p>
                    </div>
                    <div>
                        {{ $categories->links('vendor.pagination.stisla-default') }}
                    </div>
                </div>
            @else
                <p class="text-muted mb-0">No categories found.</p>
            @endif
        </div>
    </div>
@endsection
