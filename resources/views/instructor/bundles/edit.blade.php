@extends('layouts.instructor')

@section('content')
<section class="section-padding section-bg fix">
    <div class="container">
        <div class="dashboard-layout">
            @include('instructor.partials.sidebar')

            <div class="dashboard-main">
                <div class="section-title wow fadeInUp mb-3">
                    <h6>Edit Bundle</h6>
                    <h2>{{ $bundle->title }}</h2>
                </div>

                <div class="dashboard-content-section p-4">
                    <form action="{{ route('instructor.bundles.update', $bundle->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="title" class="form-label">Bundle Title</label>
                                <input type="text" class="form-control" id="title" name="title" value="{{ old('title', $bundle->title) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label for="course_category_id" class="form-label">Category</label>
                                <select class="form-select" id="course_category_id" name="course_category_id">
                                    <option value="">-- Select Category --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('course_category_id', $bundle->course_category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="course_language_id" class="form-label">Language</label>
                                <select class="form-select" id="course_language_id" name="course_language_id">
                                    <option value="">-- Select Language --</option>
                                    @foreach($languages as $lang)
                                        <option value="{{ $lang->id }}" {{ old('course_language_id', $bundle->course_language_id) == $lang->id ? 'selected' : '' }}>{{ $lang->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="5" required>{{ old('description', $bundle->description) }}</textarea>
                            </div>

                            <div class="col-md-6">
                                <label for="price" class="form-label">Price ({{ currency_symbol() }})</label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" value="{{ old('price', $bundle->price) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select w-100" id="status" name="status" required>
                                    <option value="active" {{ $bundle->status == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ $bundle->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label for="courses" class="form-label">Select Courses to Include</label>
                                <select class="form-select select2 w-100" id="courses" name="courses[]" multiple required>
                                    @php
                                        $selectedCourses = $bundle->courses->pluck('id')->toArray();
                                    @endphp
                                    @foreach($courses as $course)
                                        <option value="{{ $course->id }}" {{ in_array($course->id, $selectedCourses) ? 'selected' : '' }}>
                                            {{ $course->title }} ({{ currency_format($course->regular_price ?? $course->price) }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">Minimum 2 courses required.</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Cover Image</label>
                                @if($bundle->featured_image)
                                    <div class="mb-2">
                                        <img src="{{ $bundle->thumbnail }}" alt="Preview" class="img-thumbnail" width="140">
                                    </div>
                                @endif
                                <input type="file" class="form-control" id="featured_image" name="featured_image" accept="image/*">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Intro Trailer Video (Optional)</label>
                                @if($bundle->intro_video_url)
                                    <div class="mb-2 small text-success"><i class="fa-solid fa-circle-check me-1"></i> Intro trailer attached</div>
                                @endif
                                <input type="file" class="form-control" id="intro_video" name="intro_video" accept="video/mp4,video/webm,video/quicktime">
                            </div>

                            <div class="col-md-12 mt-2">
                                <button type="submit" class="theme-btn w-100"><i class="fas fa-save me-1"></i> Update Bundle</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
