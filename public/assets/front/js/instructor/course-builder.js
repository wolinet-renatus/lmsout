
const appBaseUrl = ($('meta[name="app-url"]').attr('content') || window.location.origin).replace(/\/+$/, '');
let currentStep = 1;
let topics = [];
window.quillEditor = null;
let topicSortableInstance = null;
const contentSortableInstances = {};

$(document).ready(function () {
    // Initialize Quill Rich Text Editor first
    if ($('.rich-editor').length) {
        window.quillEditor = new Quill('.rich-editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    ['link'],
                    [{ 'align': [] }],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    ['image']
                ]
            },
            placeholder: 'Describe your course...'
        });

        if (typeof courseData !== 'undefined' && courseData && courseData.description) {
            quillEditor.root.innerHTML = courseData.description;
        }

        $('.ql-toolbar').hide();

        $('.toolbar-btn').on('click', function (e) {
            e.preventDefault();
            const command = $(this).data('command');
            const value = $(this).data('value');

            if (command) {
                quillEditor.focus();
                if (value) {
                    quillEditor.format(command, value);
                } else {
                    quillEditor.format(command, !quillEditor.getFormat()[command]);
                }
            }
        });

        $('.format-select').on('change', function () {
            const format = $(this).val();
            quillEditor.format('header', format === 'Paragraph' ? false : parseInt(format.replace('Heading ', '')));
        });
    }

    const categorySelectEl = document.getElementById('course_category_id');
    const categoryLabelEl = document.getElementById('category_label');
    const languageSelectEl = document.getElementById('course_language_id');
    const languageLabelEl = document.getElementById('language_label');

    const syncTaxonomyLabels = () => {
        if (categorySelectEl && categoryLabelEl) {
            const selected = categorySelectEl.selectedOptions[0];
            if (selected && selected.value) {
                categoryLabelEl.value = selected.text.trim();
            } else if (selected && !selected.value) {
                categoryLabelEl.value = '';
            }
        }

        if (languageSelectEl && languageLabelEl) {
            const selected = languageSelectEl.selectedOptions[0];
            if (selected && selected.value) {
                languageLabelEl.value = selected.text.trim();
            } else if (selected && !selected.value) {
                languageLabelEl.value = '';
            }
        }
    };

    if (categorySelectEl && categoryLabelEl) {
        categorySelectEl.addEventListener('change', syncTaxonomyLabels);
    }

    if (languageSelectEl && languageLabelEl) {
        languageSelectEl.addEventListener('change', syncTaxonomyLabels);
    }

    syncTaxonomyLabels();

    // Initialize course data if editing
    if (typeof courseData !== 'undefined' && courseData) {

        if (categorySelectEl && courseData.course_category_id) {
            categorySelectEl.value = courseData.course_category_id;
        }

        if (languageSelectEl && courseData.course_language_id) {
            languageSelectEl.value = courseData.course_language_id;
        }

        topics = courseData.topics.map(function (topic) {
            return {
                id: topic.id || Date.now() + Math.random(),
                title: topic.title || '',
                description: topic.description || '',
                isFree: topic.isFree !== false,
                price: topic.price ?? 0,
                dripDays: topic.dripDays ?? '',
                dripDate: topic.dripDate || '',
                completionRule: topic.completionRule || 'all_items',
                unlockRule: topic.unlockRule || null,
                xpPoints: topic.xpPoints ?? 20,
                lessons: (topic.lessons || []).map(function (lesson) {
                    return {
                        id: lesson.id || Date.now() + Math.random(),
                        title: lesson.title || '',
                        type: 'lesson',
                        lessonType: lesson.lessonType || lesson.videoType || 'video',
                        description: lesson.description || '',
                        contentText: lesson.contentText || '',
                        interactiveConfig: lesson.interactiveConfig || null,
                        videoType: lesson.videoType || 'url',
                        videoUrl: /youtube\.com|youtu\.be|vimeo\.com/i.test(lesson.videoUrl || '') ? '' : (lesson.videoUrl || ''),
                        videoFile: null,
                        videoPath: lesson.videoPath || null,
                        storageDisk: lesson.storageDisk || 'public',
                        hlsStatus: lesson.hlsStatus || null,
                        moodleCourseId: lesson.moodleCourseId || '',
                        moodleCmid: lesson.moodleCmid || '',
                        moodleLaunchUrl: lesson.moodleLaunchUrl || '',
                        duration: lesson.duration || '',
                        completionRule: lesson.completionRule || 'manual',
                        minQuizPassScore: lesson.minQuizPassScore ?? '',
                        xpPoints: lesson.xpPoints ?? 10,
                        isPreview: lesson.isPreview || false,
                        isFree: lesson.isFree || false,
                        dripDays: lesson.dripDays ?? '',
                        dripDate: lesson.dripDate || '',
                        attachments: (lesson.attachments || []).map(a => ({ id: a.id || null, name: a.name || a.title || 'Attachment', title: a.title || '' }))
                    };
                }),
                quizzes: (topic.quizzes || []).map(function (quiz) {
                    return {
                        id: quiz.id || Date.now() + Math.random(),
                        questionBankId: quiz.questionBankId || '',
                        randomQuestionsCount: quiz.randomQuestionsCount || '',
                        shuffleQuestions: quiz.shuffleQuestions !== false,
                        maxAttempts: quiz.maxAttempts ?? 3,
                        title: quiz.title || '',
                        type: 'quiz',
                        description: quiz.description || '',
                        completionRule: quiz.completionRule || 'pass_grade',
                        xpPoints: quiz.xpPoints ?? 25,
                        questions: (quiz.questions || []).map(function (q) {
                            return {
                                id: q.id || Date.now() + Math.random(),
                                question: q.question || '',
                                type: q.type || 'multiple-choice',
                                options: q.options || [],
                                correctAnswer: Math.max(0, parseInt(q.correctAnswer ?? 0, 10) || 0),
                                correctAnswerText: q.correctAnswerText || '',
                                explanation: q.explanation || '',
                                marks: q.marks || 1
                            };
                        }),
                        passingScore: quiz.passingScore || 60,
                        timeLimit: quiz.timeLimit || ''
                    };
                }),
                assignments: (topic.assignments || []).map(function (assignment) {
                    return {
                        id: assignment.id || Date.now() + Math.random(),
                        title: assignment.title || '',
                        type: 'assignment',
                        description: assignment.description || '',
                        instructions: assignment.instructions || '',
                        rubric: Array.isArray(assignment.rubric) ? assignment.rubric : [],
                        maxScore: assignment.maxScore || 100,
                        completionRule: assignment.completionRule || 'submit',
                        xpPoints: assignment.xpPoints ?? 30,
                        attachments: assignment.attachments || []
                    };
                })
            };
        });

        if (courseData.featured_image) {
            $('#featuredImagePreview').html(`
                <div class="position-relative w-100 h-100" style="width:100%;height:100%;">
                    <img src="${courseData.featured_image}" alt="Featured Image" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
                    <span class="badge bg-dark text-white" style="position:absolute;bottom:8px;right:8px;font-size:11px;opacity:0.9;">Click to replace</span>
                </div>
            `);
            $('#removeFeaturedImageContainer').removeClass('d-none');
        }

        if (courseData.intro_video) {
            $('#introVideoPreview').html(`
                <div style="width:100%;border-radius:10px;overflow:hidden;background:#0f172a;border:2px solid #013BA6;">
                    <div style="padding:5px 10px;background:#013BA6;color:#F4ED2D;font-size:11px;font-weight:700;display:flex;justify-content:space-between;align-items:center;">
                        <span>LMS OUT NATIVE OVERVIEW</span>
                        <span style="color:#fff;font-weight:600;cursor:pointer;text-decoration:underline;">Replace Video</span>
                    </div>
                    <video src="${courseData.intro_video}" controls preload="metadata" style="width:100%;max-height:200px;display:block;background:#000;" onclick="event.stopPropagation();"></video>
                </div>
            `);
            $('#removeIntroVideoContainer').removeClass('d-none');
        }

        if (topics.length > 0) {
            topics.forEach(initialiseTopicItemsFromChildren);
            renderTopics();
        }
    }

    function toggleMaxStudentField() {
        const isChecked = $('#public_course').prop('checked');
        const maxStudentsField = $('#max_students');

        if (isChecked) {
            maxStudentsField.prop('disabled', true);
            maxStudentsField.css('opacity', '0.6');
            maxStudentsField.css('cursor', 'not-allowed');
        } else {
            maxStudentsField.prop('disabled', false);
            maxStudentsField.css('opacity', '1');
            maxStudentsField.css('cursor', 'text');
        }
    }

    toggleMaxStudentField();

    $('#public_course').on('change', toggleMaxStudentField);

    $('#schedule_enabled').on('change', function () {
        const isChecked = $(this).prop('checked');
        const datePicker = $('#schedule-date-picker');

        if (isChecked) {
            datePicker.slideDown(300);
        } else {
            datePicker.slideUp(300);
            $('#schedule_date').val('');
        }
    });

    $('.progress-step').on('click', function () {
        const step = $(this).data('step');
        changeStep(step);
    });

    $('.tab-btn').on('click', function () {
        const tab = $(this).data('tab');
        if (tab) {
            $('.tab-btn').removeClass('active');
            $(this).addClass('active');
            $('.tab-pane').removeClass('active');
            $(`#${tab}-tab`).addClass('active');
        }
    });

    $('input[name="pricing_model"]').on('change', function () {
        if ($(this).val() === 'paid') {
            $('#pricingFields').slideDown();
        } else {
            $('#pricingFields').slideUp();
        }
    });

    const $pricingFields = $('#pricingFields');
    if ($pricingFields.length) {
        const exchangeRate = parseFloat($pricingFields.data('exchange-rate')) || 2500;
        let lastSelectedCurrency = $('input[name="price_currency"]:checked').val() || 'TZS';

        const formatMoneyPreview = (amount, code) => {
            const num = parseFloat(amount);
            if (isNaN(num) || num <= 0) return null;
            const formatted = num.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            return code === 'USD' ? `$${formatted}` : `TZS ${formatted}`;
        };

        const refreshPriceConversionPreview = () => {
            const currentCode = $('input[name="price_currency"]:checked').val() || 'TZS';
            const targetCode = currentCode === 'USD' ? 'TZS' : 'USD';
            const symbol = currentCode === 'USD' ? '$' : 'TZS';
            $('.lmsout-price-currency-symbol').text(symbol);

            const regVal = parseFloat($('#regularPriceInput').val());
            const saleVal = parseFloat($('#salePriceInput').val());
            const convert = (val) => currentCode === 'USD' ? (val * exchangeRate) : (val / exchangeRate);

            const parts = [];
            if (!isNaN(regVal) && regVal > 0) {
                parts.push(`Regular: <strong>${formatMoneyPreview(convert(regVal), targetCode)}</strong>`);
            }
            if (!isNaN(saleVal) && saleVal > 0) {
                parts.push(`Sale: <strong>${formatMoneyPreview(convert(saleVal), targetCode)}</strong>`);
            }

            const label = targetCode === 'USD' ? 'USD ($)' : 'TSH (TZS)';
            $('#lmsout-price-conversion-preview').html(
                parts.length
                    ? `<i class="fa-solid fa-right-left mr-1"></i> Equivalent in ${label}: ${parts.join(' &middot; ')}`
                    : ''
            );
        };

        $('input[name="price_currency"]').on('change', function () {
            const nextCode = $(this).val();
            if (nextCode && nextCode !== lastSelectedCurrency) {
                const convertInput = ($input) => {
                    const val = parseFloat($input.val());
                    if (!isNaN(val) && val > 0) {
                        const converted = nextCode === 'TZS' ? (val * exchangeRate) : (val / exchangeRate);
                        $input.val(converted.toFixed(2));
                    }
                };
                convertInput($('#regularPriceInput'));
                convertInput($('#salePriceInput'));
                lastSelectedCurrency = nextCode;
            }
            refreshPriceConversionPreview();
        });

        $('#regularPriceInput, #salePriceInput').on('input', refreshPriceConversionPreview);
        refreshPriceConversionPreview();
    }

    $('#featuredImage').on('change', function (e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                $('#featuredImagePreview').html(`
                    <div class="position-relative w-100 h-100" style="width:100%;height:100%;">
                        <img src="${e.target.result}" alt="Featured Image" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
                        <span class="badge bg-primary text-white" style="position:absolute;bottom:8px;right:8px;font-size:11px;">Ready to upload</span>
                    </div>
                `);
                $('#removeFeaturedImageFlag').val('0');
                $('#removeFeaturedImageContainer').removeClass('d-none');
            };
            reader.readAsDataURL(file);
        }
    });
    $('#featuredImagePreview').on('click', function () {
        $('#featuredImage').click();
    });

    $('#introVideo').on('change', async function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const maxSize = 512 * 1024 * 1024;
        if (file.size > maxSize) {
            alert('Intro video exceeds the 512MB maximum file size.');
            e.target.value = '';
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        $('#introVideoPreview').html(`
            <div style="width:100%;border-radius:10px;overflow:hidden;background:#0f172a;border:2px solid #013BA6;">
                <div style="padding:5px 10px;background:#013BA6;color:#F4ED2D;font-size:11px;font-weight:700;display:flex;justify-content:space-between;align-items:center;gap:8px;">
                    <span class="text-truncate" style="max-width:65%;" id="introVideoStatusLabel"><i class="fa-solid fa-spinner fa-spin me-1"></i> Uploading ${file.name} (0%)</span>
                    <span style="color:#fff;font-weight:600;cursor:pointer;text-decoration:underline;">Replace Video</span>
                </div>
                <div id="introVideoProgressWrap" style="height:4px;background:#1e293b;width:100%;">
                    <div id="introVideoProgressBar" style="height:100%;width:0%;background:#22c55e;transition:width 0.15s ease;"></div>
                </div>
                <video src="${objectUrl}" controls playsinline preload="metadata" style="width:100%;max-height:200px;display:block;background:#000;" onclick="event.stopPropagation();"></video>
            </div>
        `);
        $('#removeIntroVideoFlag').val('0');
        $('#removeIntroVideoContainer').removeClass('d-none');

        const uploadUrl = (window.courseBuilderRoutes && window.courseBuilderRoutes.uploadLessonVideo) || '';
        const csrfToken = (window.courseBuilderRoutes && window.courseBuilderRoutes.csrf) || $('input[name="_token"]').val() || '';
        if (!uploadUrl) return;

        const chunkSize = 2 * 1024 * 1024;
        const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
        const uploadId = 'iv_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
        const courseIdVal = (typeof courseData !== 'undefined' && courseData && courseData.id) ? courseData.id : '';

        try {
            let finalResult = null;
            for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
                const start = chunkIndex * chunkSize;
                const end = Math.min(file.size, start + chunkSize);
                const blob = file.slice(start, end);

                const fd = new FormData();
                fd.append('target', 'intro');
                if (courseIdVal) fd.append('course_id', courseIdVal);
                if (totalChunks === 1) {
                    fd.append('video', file, file.name);
                } else {
                    fd.append('chunk', blob, file.name);
                    fd.append('upload_id', uploadId);
                    fd.append('chunk_index', String(chunkIndex));
                    fd.append('total_chunks', String(totalChunks));
                }
                fd.append('file_name', file.name);

                const resp = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: fd
                });

                const data = await resp.json().catch(() => ({}));
                if (!resp.ok || !data.success) {
                    throw new Error(data.message || `Upload failed (HTTP ${resp.status})`);
                }

                const pct = Math.min(99, Math.round(((chunkIndex + 1) / totalChunks) * 100));
                $('#introVideoStatusLabel').html(`<i class="fa-solid fa-spinner fa-spin me-1"></i> Uploading ${file.name} (${pct}%)`);
                $('#introVideoProgressBar').css('width', pct + '%');

                if (data.completed) {
                    finalResult = data;
                }
            }

            if (finalResult && finalResult.path) {
                $('#introVideoPath').val(finalResult.path);
                $('#introVideoDisk').val(finalResult.disk || 'rustfs_media');
                $('#removeIntroVideoFlag').val('0');
                // Clear raw file input so final Publish/Save FormData stays fast & tiny
                e.target.value = '';
                $('#introVideoProgressBar').css('width', '100%');
                $('#introVideoStatusLabel').html(`<i class="fa-solid fa-circle-check text-success me-1"></i> ${file.name} — Saved (${finalResult.disk || 'rustfs_media'})`);
                if (finalResult.url) {
                    $('#introVideoPreview video').attr('src', finalResult.url);
                }
            }
        } catch (err) {
            $('#introVideoStatusLabel').html(`<i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> ${err.message || 'Upload failed'} — will retry on Save`);
            $('#introVideoProgressBar').css({ width: '100%', background: '#ef4444' });
        }
    });
    $('#introVideoPreview').on('click', function () {
        $('#introVideo').click();
    });

    $('#courseBuilderForm').on('submit', function (e) {
        e.preventDefault();
        submitForm();
    });


});

function changeStep(step) {
    currentStep = step;
    $('.builder-step').removeClass('active');
    $(`.builder-step[data-step="${step}"]`).addClass('active');
    $('.progress-step').removeClass('active');
    $(`.progress-step[data-step="${step}"]`).addClass('active');

    if (step === 1) {
        $('.btn-prev').hide();
    } else {
        $('.btn-prev').show();
    }

    if (step === 3) {
        $('.btn-next').html('<i class="fa-solid fa-save"></i> Save as Draft');
        $('.btn-next').attr('onclick', 'submitForm(false)');
        $('#publishBtn').show();
    } else {
        $('.btn-next').html('Next <i class="fa-solid fa-chevron-right"></i>');
        $('.btn-next').attr('onclick', 'nextStep()');
        $('#publishBtn').hide();
    }
}

function nextStep() {
    if (currentStep < 3) {
        changeStep(currentStep + 1);
    }
}

function previousStep() {
    if (currentStep > 1) {
        changeStep(currentStep - 1);
    }
}

$(document).on('click', '#publishBtn', function () {
    submitForm(true);
});

function submitForm(publish = false) {
    const form = $('#courseBuilderForm')[0];
    const formData = new FormData();

    const csrfToken = $('input[name="_token"]').val();
    formData.append('_token', csrfToken);

    const methodInput = $('input[name="_method"]');
    if (methodInput.length > 0) {
        formData.append('_method', methodInput.val());
    }

    $(form).find('input[type="text"], input[type="number"], input[type="email"], input[type="url"], input[type="datetime-local"], input[type="hidden"], select, textarea, input[type="radio"]:checked').each(function () {
        const name = $(this).attr('name');
        const value = $(this).val();
        if (!name || name === '_token' || name === '_method' || name === 'public_course' || name === 'schedule_enabled' || name === 'is_live_course' || (quillEditor && name === 'description')) {
            return;
        }
        if ($(this).prop('disabled')) {
            return;
        }
        // Skip hidden fallback if a checkbox with the same name exists in the form
        if ($(this).attr('type') === 'hidden' && $(form).find(`input[type="checkbox"][name="${name}"]`).length > 0) {
            return;
        }
        if (value !== null && value !== undefined) {
            formData.append(name, value);
        }
    });

    const handledCheckboxes = new Set(['public_course', 'schedule_enabled', 'is_live_course']);
    $(form).find('input[type="checkbox"]').each(function () {
        const name = $(this).attr('name');
        if (!name || handledCheckboxes.has(name)) {
            return;
        }
        handledCheckboxes.add(name);
        formData.append(name, $(this).is(':checked') ? '1' : '0');
    });

    const publicCourseCheckbox = $('#public_course');
    formData.append('public_course', publicCourseCheckbox.is(':checked') ? '1' : '0');

    const scheduleEnabledCheckbox = $('#schedule_enabled');
    formData.append('schedule_enabled', scheduleEnabledCheckbox.is(':checked') ? '1' : '0');

    const isLiveCourseCheckbox = $('#is_live_course');
    if (isLiveCourseCheckbox.length > 0) {
        formData.append('is_live_course', isLiveCourseCheckbox.is(':checked') ? '1' : '0');
    }

    const featuredImageInput = document.getElementById('featuredImage');
    if (featuredImageInput && featuredImageInput.files && featuredImageInput.files.length > 0) {
        formData.append('featured_image', featuredImageInput.files[0]);
    }

    const introVideoInput = document.getElementById('introVideo');
    if (introVideoInput && introVideoInput.files && introVideoInput.files.length > 0) {
        formData.append('intro_video', introVideoInput.files[0]);
    }

    if (publish) {
        formData.append('status', 'published');
        formData.append('publish', '1');
    } else {
        formData.append('status', 'draft');
    }

    if (quillEditor) {
        const content = quillEditor.root.innerHTML;
        $('.rich-editor-textarea').val(content);
        formData.append('description', content);
    }

    const isPersistedId = (val) => {
        if (val === null || val === undefined || val === '') return false;
        const n = Number(val);
        return Number.isInteger(n) && n > 0 && n < 100000000000;
    };

    topics.forEach((topic, topicIndex) => {
        formData.append(`topics[${topicIndex}][title]`, topic.title || '');
        formData.append(`topics[${topicIndex}][description]`, topic.description || '');
        const topicIsFree = topic.isFree !== false && !(parseFloat(topic.price || 0) > 0 && topic.isFree === false);
        formData.append(`topics[${topicIndex}][is_free]`, topicIsFree ? '1' : '0');
        formData.append(`topics[${topicIndex}][price]`, topicIsFree ? '0' : (topic.price || '0'));
        if (topic.dripDays !== undefined && topic.dripDays !== '' && topic.dripDays !== null) {
            formData.append(`topics[${topicIndex}][drip_days]`, topic.dripDays);
        }
        if (topic.dripDate) {
            formData.append(`topics[${topicIndex}][drip_date]`, topic.dripDate);
        }
        formData.append(`topics[${topicIndex}][completion_rule]`, topic.completionRule || 'all_items');
        formData.append(`topics[${topicIndex}][xp_points]`, topic.xpPoints ?? 20);
        if (topic.unlockRule) {
            formData.append(`topics[${topicIndex}][unlock_rule]`, JSON.stringify(topic.unlockRule));
        }
        formData.append(`topics[${topicIndex}][order]`, topicIndex);

        if (isPersistedId(topic.id)) {
            formData.append(`topics[${topicIndex}][id]`, topic.id);
        }

        if (topic.lessons && topic.lessons.length > 0) {
            topic.lessons.forEach((lesson, lessonIndex) => {
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][title]`, lesson.title || '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][lesson_type]`, lesson.lessonType || lesson.videoType || 'video');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][description]`, lesson.description || '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][content_text]`, lesson.contentText || '');
                if (lesson.interactiveConfig) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][interactive_config]`, JSON.stringify(lesson.interactiveConfig));
                }
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_type]`, lesson.videoType || 'url');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_url]`, lesson.videoUrl || '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][duration]`, lesson.duration || '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][completion_rule]`, lesson.completionRule || 'manual');
                if (lesson.minQuizPassScore !== undefined && lesson.minQuizPassScore !== '' && lesson.minQuizPassScore !== null) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][min_quiz_pass_score]`, lesson.minQuizPassScore);
                }
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][xp_points]`, lesson.xpPoints ?? 10);
                const isPreview = lesson.isPreview === true || lesson.isPreview === 'true' || lesson.isPreview === 1 || lesson.isPreview === '1';
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][is_preview]`, isPreview ? '1' : '0');
                const isLessonFree = lesson.isFree === true || lesson.isFree === 'true' || lesson.isFree === 1 || lesson.isFree === '1';
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][is_free]`, isLessonFree ? '1' : '0');
                if (lesson.dripDays !== undefined && lesson.dripDays !== '' && lesson.dripDays !== null) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][drip_days]`, lesson.dripDays);
                }
                if (lesson.dripDate) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][drip_date]`, lesson.dripDate);
                }
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][order]`, lessonIndex);

                if (isPersistedId(lesson.id)) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][id]`, lesson.id);
                }
                if (lesson.videoPath) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_path]`, lesson.videoPath);
                }
                if (lesson.storageDisk) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][storage_disk]`, lesson.storageDisk);
                }
                if (lesson.moodleCourseId) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][moodle_course_id]`, lesson.moodleCourseId);
                }
                if (lesson.moodleCmid) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][moodle_cmid]`, lesson.moodleCmid);
                }
                if (lesson.moodleLaunchUrl) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][moodle_launch_url]`, lesson.moodleLaunchUrl);
                }

                if ((lesson.videoType === 'upload' || lesson.videoType === 'rustfs') && lesson.videoFile && lesson.videoFile.file) {
                    const videoFile = lesson.videoFile.file;
                    if (videoFile instanceof File) {
                        formData.append(`lesson_video_${topicIndex}_${lessonIndex}`, videoFile);
                        formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_file]`, videoFile);
                    }
                }

                if (Array.isArray(lesson.attachments) && lesson.attachments.length > 0) {
                    let attachUploadIdx = 0;
                    let existingAttachIdx = 0;
                    lesson.attachments.forEach(att => {
                        if (att && att.file instanceof File) {
                            formData.append(`lesson_attachment_${topicIndex}_${lessonIndex}_${attachUploadIdx}`, att.file);
                            attachUploadIdx++;
                        } else if (att && isPersistedId(att.id)) {
                            formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][existing_attachments][${existingAttachIdx}][id]`, att.id);
                            existingAttachIdx++;
                        }
                    });
                }
            });
        }

        // Process quizzes
        if (topic.quizzes && topic.quizzes.length > 0) {
            topic.quizzes.forEach((quiz, quizIndex) => {
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][title]`, quiz.title || '');
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][description]`, quiz.description || '');
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][passing_score]`, quiz.passingScore || 60);
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][time_limit]`, quiz.timeLimit || '');
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][shuffle_questions]`, quiz.shuffleQuestions === false ? '0' : '1');
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][max_attempts]`, quiz.maxAttempts || 3);
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][completion_rule]`, quiz.completionRule || 'pass_grade');
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][xp_points]`, quiz.xpPoints ?? 25);
                if (quiz.questionBankId) {
                    formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][question_bank_id]`, quiz.questionBankId);
                }
                if (quiz.randomQuestionsCount) {
                    formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][random_questions_count]`, quiz.randomQuestionsCount);
                }
                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][order]`, quizIndex);

                if (isPersistedId(quiz.id)) {
                    formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][id]`, quiz.id);
                }

                if (quiz.questions && quiz.questions.length > 0) {
                    quiz.questions.forEach((question, qIndex) => {
                        formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][question]`, question.question || '');
                        formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][type]`, question.type || 'multiple-choice');
                        formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][correct_answer]`, Math.max(0, parseInt(question.correctAnswer ?? 0, 10) || 0));
                        formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][correct_answer_text]`, question.correctAnswerText || '');
                        formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][explanation]`, question.explanation || '');
                        formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][marks]`, question.marks || 1);
                        formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][order]`, qIndex);

                        if (isPersistedId(question.id)) {
                            formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][id]`, question.id);
                        }

                        if (question.options && Array.isArray(question.options)) {
                            question.options.forEach((option, optIndex) => {
                                const val = typeof option === 'object' && option !== null ? JSON.stringify(option) : (option || '');
                                formData.append(`topics[${topicIndex}][quizzes][${quizIndex}][questions][${qIndex}][options][${optIndex}]`, val);
                            });
                        }
                    });
                }
            });
        }

        // Process assignments
        if (topic.assignments && topic.assignments.length > 0) {
            topic.assignments.forEach((assignment, assignmentIndex) => {
                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][title]`, assignment.title || '');
                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][description]`, assignment.description || '');
                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][instructions]`, assignment.instructions || '');
                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][max_score]`, assignment.maxScore || 100);
                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][completion_rule]`, assignment.completionRule || 'submit');
                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][xp_points]`, assignment.xpPoints ?? 30);
                if (Array.isArray(assignment.rubric)) {
                    formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][rubric]`, JSON.stringify(assignment.rubric));
                }
                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][order]`, assignmentIndex);

                if (isPersistedId(assignment.id)) {
                    formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][id]`, assignment.id);
                }

                if (assignment.attachments && assignment.attachments.length > 0) {
                    let existingAssignFileIdx = 0;
                    assignment.attachments.forEach((fileObj, fileIndex) => {
                        if (fileObj.file && fileObj.file instanceof File) {
                            const file = fileObj.file;
                            formData.append(`assignment_file_${topicIndex}_${assignmentIndex}_${fileIndex}`, file);
                            formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][files][]`, file);
                            return;
                        }
                        if (isPersistedId(fileObj.id)) {
                            formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][existing_files][${existingAssignFileIdx}][id]`, fileObj.id);
                            if (fileObj.url) {
                                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][existing_files][${existingAssignFileIdx}][url]`, fileObj.url);
                            }
                            if (fileObj.name) {
                                formData.append(`topics[${topicIndex}][assignments][${assignmentIndex}][existing_files][${existingAssignFileIdx}][name]`, fileObj.name);
                            }
                            existingAssignFileIdx++;
                        }
                    });
                }
            });
        }
    });

    const submitBtn = $('.btn-next');
    const publishBtn = $('#publishBtn');
    const originalNextText = submitBtn.html();
    const originalPublishText = publishBtn.html();
    const isPublishing = publish;

    // Disable both buttons
    submitBtn.prop('disabled', true);
    publishBtn.prop('disabled', true);

    if (isPublishing) {
        publishBtn.html('<i class="fa-solid fa-spinner fa-spin"></i> Publishing...');
    } else {
        submitBtn.html('<i class="fa-solid fa-spinner fa-spin"></i> Saving...');
    }

    $.ajax({
        url: form.action,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        success: function (response) {
            const savedStatus = response && response.course ? response.course.status : (isPublishing ? 'published' : 'draft');
            const isPublishedNow = savedStatus === 'published';
            const isPendingReview = savedStatus === 'pending';
            const successText = isPublishedNow
                ? '<i class="fa-solid fa-check-circle"></i> Published!'
                : (isPendingReview ? '<i class="fa-solid fa-clock"></i> Submitted for Review!' : '<i class="fa-solid fa-check"></i> Course Saved!');
            const badgeColor = isPendingReview ? '#3b82f6' : '#10b981';

            submitBtn.prop('disabled', false).html(successText);
            publishBtn.prop('disabled', false).html(isPublishing ? successText : originalPublishText);
            submitBtn.css('background', badgeColor);
            if (isPublishing) publishBtn.css('background', badgeColor);

            $('#publishBtn').hide();

            $('.course-builder-form .alert-danger').remove();

            const successMessage = (response && response.message)
                ? response.message
                : (isPublishedNow
                    ? 'Course published successfully!'
                    : (isPendingReview ? 'Course submitted successfully! It is pending admin approval.' : 'Course saved as draft successfully!'));

            const successHtml = `
                <div class="alert alert-success" style="background: ${badgeColor}; color: white; border: none; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px;">
                    <i class="fa-solid fa-${isPublishing ? 'rocket' : 'check-circle'} me-2"></i>
                    <strong>Success!</strong> ${successMessage}
                </div>
            `;
            $('.course-builder-form').prepend(successHtml);

            $('html, body').animate({ scrollTop: 0 }, 500);

            setTimeout(function () {
                const fallbackCoursesUrl = (window.courseBuilderRoutes && window.courseBuilderRoutes.coursesIndex) || '/admin/courses';
                if (response && response.course && response.course.url) {
                    window.location.href = response.course.url;
                } else if (response && response.redirect_url) {
                    window.location.href = response.redirect_url;
                } else {
                    window.location.href = fallbackCoursesUrl;
                }
            }, 1500);
        },
        error: function (xhr) {
            submitBtn.prop('disabled', false).html(originalNextText);
            publishBtn.prop('disabled', false).html(originalPublishText);

            $('.course-builder-form .alert-success').remove();

            if (xhr.status === 422) {
                const response = xhr.responseJSON;
                let errorHtml = '<div class="alert alert-danger" style="background: #ef4444; color: white; border: none; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px;"><ul class="mb-0" style="padding-left: 20px;">';

                if (response && response.errors) {
                    Object.keys(response.errors).forEach(function (key) {
                        response.errors[key].forEach(function (error) {
                            errorHtml += '<li>' + error + '</li>';
                        });
                    });
                } else if (response && response.message) {
                    errorHtml += '<li>' + response.message + '</li>';
                } else {
                    errorHtml += '<li>Please check the form for errors.</li>';
                }

                errorHtml += '</ul></div>';
                $('.course-builder-form').prepend(errorHtml);
            } else {
                const errorMessage = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'An error occurred while creating the course. Please try again.';

                const errorHtml = `
                    <div class="alert alert-danger" style="background: #ef4444; color: white; border: none; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px;">
                        <i class="fa-solid fa-exclamation-circle me-2"></i>
                        <strong>Error!</strong> ${errorMessage}
                    </div>
                `;
                $('.course-builder-form').prepend(errorHtml);
            }

            $('html, body').animate({ scrollTop: 0 }, 500);
        }
    });
}

function addTopic() {
    const topicId = Date.now();
    const nextNum = topics.length + 1;
    const topic = {
        id: topicId,
        title: `Module ${nextNum}: New Module`,
        description: '',
        lessons: [],
        quizzes: [],
        assignments: [],
        items: []
    };
    topics.push(topic);
    renderTopics();
}

function buildOutFullModuleObject(moduleNum, customTitle = null, customDesc = null, idSeed = null) {
    const base = idSeed || (Date.now() * 10);
    const sub1Id = base + 1;
    const sub2Id = base + 2;
    const flashId = base + 3;
    const tableId = base + 4;
    const forumId = base + 5;
    const checklistId = base + 6;
    const keyTermsId = base + 7;
    const pracId = base + 8;
    const quizId = base + 9;

    return {
        id: base,
        title: customTitle || `Module ${moduleNum}: Module Title`,
        description: customDesc || 'By the end of this module, learners should be able to:\n1. Explain core concepts and foundational principles.\n2. Apply practical workflows in real-world tasks.',
        isFree: moduleNum === 1,
        price: 0,
        xpPoints: 50,
        lessons: [
            {
                id: sub1Id,
                title: `Sub-Topic ${moduleNum}.1: Core Concepts & Learning Outcomes`,
                type: 'lesson',
                lessonType: 'rich_page',
                description: 'Foundational concepts, definitions, and module roadmap.',
                contentText: '<h4>Learning Outcomes</h4><ul><li>Define the core concepts covered in this module.</li><li>Apply essential workflows in practical scenarios.</li></ul><h4>Core Notes</h4><p>Add structured topic notes, comparison tables, and examples here...</p>',
                interactiveConfig: null,
                videoType: 'rich_page',
                videoUrl: '',
                videoFile: null,
                duration: '20',
                completionRule: 'view',
                xpPoints: 10,
                isPreview: moduleNum === 1,
                isLive: false,
            },
            {
                id: sub2Id,
                title: `Sub-Topic ${moduleNum}.2: Applied Demonstration & Walkthrough`,
                type: 'lesson',
                lessonType: 'video',
                description: 'Step-by-step demonstration and guided practice.',
                contentText: '',
                interactiveConfig: null,
                videoType: 'rustfs',
                videoUrl: '',
                videoFile: null,
                duration: '15',
                completionRule: 'view',
                xpPoints: 10,
                isPreview: false,
                isLive: false,
            },
            {
                id: flashId,
                title: `Interactive Game ${moduleNum}.1: Concept Recall Flashcards`,
                type: 'lesson',
                lessonType: 'interactive',
                description: 'Flip each card to reinforce essential terminology and applied decisions.',
                contentText: '',
                interactiveConfig: {
                    activity_type: 'flashcards',
                    cards: [
                        { front: 'Core Concept #1 — Replace with key question or term', back: 'Clear, concise answer or real-world explanation.' },
                        { front: 'Core Concept #2 — Replace with scenario prompt', back: 'Recommended action or verified principle.' }
                    ]
                },
                videoType: 'interactive',
                videoUrl: '',
                videoFile: null,
                duration: '10',
                completionRule: 'min_score',
                xpPoints: 15,
                isPreview: false,
                isLive: false,
            },
            {
                id: tableId,
                title: `Interactive Data Table ${moduleNum}.1: Reference & Comparison Matrix`,
                type: 'lesson',
                lessonType: 'table',
                description: 'Editable comparison table learners can study and extend.',
                contentText: '',
                interactiveConfig: {
                    activity_type: 'table',
                    columns: ['Concept / Tool', 'Key Characteristic', 'Practical Application'],
                    rows: [
                        ['Example Item A', 'Core feature or rule', 'Where learners apply it'],
                        ['Example Item B', 'Alternative approach', 'When to choose this option']
                    ]
                },
                videoType: 'table',
                videoUrl: '',
                videoFile: null,
                duration: '10',
                completionRule: 'view',
                xpPoints: 10,
                isPreview: false,
                isLive: false,
            },
            {
                id: forumId,
                title: `Module ${moduleNum} Discussion Forum: Applied Reflection`,
                type: 'lesson',
                lessonType: 'forum',
                description: 'Peer-to-peer discussion and instructor Q&A.',
                contentText: '',
                interactiveConfig: {
                    activity_type: 'forum',
                    prompt: 'Share one real-world example of how you applied the concepts from this module and comment on a classmate\'s post.'
                },
                videoType: 'forum',
                videoUrl: '',
                videoFile: null,
                duration: '10',
                completionRule: 'view',
                xpPoints: 10,
                isPreview: false,
                isLive: false,
            },
            {
                id: checklistId,
                title: `Self-Assessment Section B: Practical Skills Checklist`,
                type: 'lesson',
                lessonType: 'checklist',
                description: 'Tick off each practical competency as you master it.',
                contentText: '',
                interactiveConfig: {
                    activity_type: 'checklist',
                    items: [
                        'Explain the core concepts and terminology of this module',
                        'Complete the guided practical walkthrough independently',
                        'Review and verify all key terms before attempting the quiz'
                    ]
                },
                videoType: 'checklist',
                videoUrl: '',
                videoFile: null,
                duration: '10',
                completionRule: 'view',
                xpPoints: 10,
                isPreview: false,
                isLive: false,
            },
            {
                id: keyTermsId,
                title: `Key Terms & Module ${moduleNum} Glossary`,
                type: 'lesson',
                lessonType: 'rich_page',
                description: 'Glossary of essential terms and module takeaways.',
                contentText: '<h4>Key Terms and Definitions</h4><ul><li><strong>Term 1:</strong> Clear definition.</li><li><strong>Term 2:</strong> Clear definition.</li></ul>',
                interactiveConfig: null,
                videoType: 'rich_page',
                videoUrl: '',
                videoFile: null,
                duration: '10',
                completionRule: 'view',
                xpPoints: 5,
                isPreview: false,
                isLive: false,
            }
        ],
        quizzes: [
            {
                id: quizId,
                title: `Module ${moduleNum} Self-Assessment Quiz (Section A)`,
                type: 'quiz',
                description: 'Multi-type knowledge check synced with the Sovereign Moodle Engine.',
                passingScore: 60,
                timeLimit: 15,
                questions: [
                    {
                        id: base + 91,
                        question: `Which statement best summarizes the main learning outcome of Module ${moduleNum}?`,
                        type: 'multiple-choice',
                        options: [
                            'Applying structured domain principles to solve real-world tasks accurately',
                            'Memorizing definitions without practical verification',
                            'Skipping documentation and review steps',
                            'None of the above'
                        ],
                        correctAnswer: 0,
                        explanation: 'Replace this starter question with a domain-specific check for your module.',
                        marks: 1
                    },
                    {
                        id: base + 92,
                        question: 'Reviewing practical checklists and verifying outputs improves long-term skill retention.',
                        type: 'true-false',
                        options: ['True', 'False'],
                        correctAnswer: 0,
                        explanation: 'True. Active recall and hands-on verification strengthen mastery.',
                        marks: 1
                    }
                ]
            }
        ],
        assignments: [
            {
                id: pracId,
                title: `Practical Activity ${moduleNum}.1: Hands-On Task`,
                type: 'assignment',
                description: 'Complete the practical exercise and submit your work.',
                instructions: 'Follow the step-by-step instructions and upload your PDF, screenshot, or document.',
                maxScore: 100,
                rubric: [
                    { criterion: 'Accuracy & Completeness', points: 40, description: 'All required steps completed accurately.' },
                    { criterion: 'Applied Analysis / Execution', points: 40, description: 'Demonstrates practical mastery of module skills.' },
                    { criterion: 'Clarity & Presentation', points: 20, description: 'Clean, well-structured submission.' }
                ],
                attachments: []
            }
        ],
        items: [
            { id: sub1Id, type: 'lesson' },
            { id: sub2Id, type: 'lesson' },
            { id: flashId, type: 'lesson' },
            { id: tableId, type: 'lesson' },
            { id: forumId, type: 'lesson' },
            { id: checklistId, type: 'lesson' },
            { id: pracId, type: 'assignment' },
            { id: quizId, type: 'quiz' },
            { id: keyTermsId, type: 'lesson' }
        ]
    };
}

function applyCurriculumTemplate(templateKey) {
    const startNum = topics.length + 1;
    const seedBase = Date.now() * 100;

    if (templateKey === 'out_full_module') {
        topics.push(buildOutFullModuleObject(startNum, null, null, seedBase));
    } else if (templateKey === 'out_short_course_3m') {
        const defs = [
            {
                title: `Module ${startNum}: Foundations & Core Principles`,
                desc: 'Establish foundational concepts, terminology, and essential workflows.'
            },
            {
                title: `Module ${startNum + 1}: Applied Tools & Practical Workflows`,
                desc: 'Apply core concepts using real-world tools, data tables, and collaborative labs.'
            },
            {
                title: `Module ${startNum + 2}: Capstone Practice & Competency Evaluation`,
                desc: 'Synthesize skills in a graded capstone assignment and final self-assessment.'
            }
        ];
        defs.forEach((d, idx) => {
            topics.push(buildOutFullModuleObject(startNum + idx, d.title, d.desc, seedBase + (idx * 200)));
        });
    } else if (templateKey === 'practical_lab') {
        const base = seedBase;
        const vidId = base + 1;
        const boardId = base + 2;
        const chkId = base + 3;
        const pracId = base + 4;
        topics.push({
            id: base,
            title: `Module ${startNum}: Practical Lab & Workshop`,
            description: 'Hands-on demonstration, collaborative strategy board, skills checklist, and rubric-graded lab submission.',
            isFree: startNum === 1,
            price: 0,
            xpPoints: 50,
            lessons: [
                {
                    id: vidId,
                    title: `Sub-Topic ${startNum}.1: Live Lab Walkthrough Video`,
                    type: 'lesson',
                    lessonType: 'video',
                    description: 'Step-by-step demonstration of the lab workflow.',
                    contentText: '',
                    interactiveConfig: null,
                    videoType: 'rustfs',
                    videoUrl: '',
                    videoFile: null,
                    duration: '15',
                    completionRule: 'view',
                    xpPoints: 10,
                    isPreview: false,
                    isLive: false,
                },
                {
                    id: boardId,
                    title: `Collaborative Strategy Board: Plan -> Build -> Verify`,
                    type: 'lesson',
                    lessonType: 'board',
                    description: 'Organize lab observations and action items across 3 columns.',
                    contentText: '',
                    interactiveConfig: {
                        activity_type: 'board',
                        prompt: 'Track your lab progress across Plan, Build, and Verify.',
                        columns: ['Plan', 'Build', 'Verify'],
                        notes: [
                            { column: 'Plan', text: 'Define requirements and gather sample data' },
                            { column: 'Build', text: 'Execute core practical steps cleanly' },
                            { column: 'Verify', text: 'Test outputs against rubric criteria' }
                        ]
                    },
                    videoType: 'board',
                    videoUrl: '',
                    videoFile: null,
                    duration: '15',
                    completionRule: 'view',
                    xpPoints: 15,
                    isPreview: false,
                    isLive: false,
                },
                {
                    id: chkId,
                    title: `Lab Competency Checklist`,
                    type: 'lesson',
                    lessonType: 'checklist',
                    description: 'Verify every lab requirement before submitting.',
                    contentText: '',
                    interactiveConfig: {
                        activity_type: 'checklist',
                        items: [
                            'Environment or workspace prepared cleanly',
                            'All practical steps executed and tested',
                            'Screenshots or final deliverable exported for submission'
                        ]
                    },
                    videoType: 'checklist',
                    videoUrl: '',
                    videoFile: null,
                    duration: '10',
                    completionRule: 'view',
                    xpPoints: 10,
                    isPreview: false,
                    isLive: false,
                }
            ],
            quizzes: [],
            assignments: [
                {
                    id: pracId,
                    title: `Lab Deliverable ${startNum}.1: Practical Submission`,
                    type: 'assignment',
                    description: 'Submit your completed lab artifact and brief reflection.',
                    instructions: 'Upload your final output (PDF, ZIP, screenshot, or link) along with a 3-sentence summary of what you verified.',
                    maxScore: 100,
                    rubric: [
                        { criterion: 'Technical Execution', points: 60, description: 'Working, verified lab output.' },
                        { criterion: 'Documentation & Reflection', points: 40, description: 'Clear explanation of steps and results.' }
                    ],
                    attachments: []
                }
            ],
            items: [
                { id: vidId, type: 'lesson' },
                { id: boardId, type: 'lesson' },
                { id: chkId, type: 'lesson' },
                { id: pracId, type: 'assignment' }
            ]
        });
    } else if (templateKey === 'assessment_review') {
        const base = seedBase;
        const termsId = base + 1;
        const flashId = base + 2;
        const forumId = base + 3;
        const quizId = base + 4;
        topics.push({
            id: base,
            title: `Module ${startNum}: Revision & Competency Assessment`,
            description: 'Consolidate key terms, play flashcards recall, discuss open questions, and pass the final quiz.',
            isFree: false,
            price: 0,
            xpPoints: 40,
            lessons: [
                {
                    id: termsId,
                    title: `Key Terms & Exam Summary Sheet`,
                    type: 'lesson',
                    lessonType: 'rich_page',
                    description: 'Concise revision notes and essential glossary.',
                    contentText: '<h4>Revision Summary</h4><p>Summarize the top takeaways and key terms learners should master before taking the assessment.</p>',
                    interactiveConfig: null,
                    videoType: 'rich_page',
                    videoUrl: '',
                    videoFile: null,
                    duration: '15',
                    completionRule: 'view',
                    xpPoints: 10,
                    isPreview: false,
                    isLive: false,
                },
                {
                    id: flashId,
                    title: `Revision Game: Quick-Recall Flashcards`,
                    type: 'lesson',
                    lessonType: 'interactive',
                    description: 'Rapid recall practice before the graded quiz.',
                    contentText: '',
                    interactiveConfig: {
                        activity_type: 'flashcards',
                        cards: [
                            { front: 'Key Revision Question 1', back: 'Concise verified answer.' },
                            { front: 'Key Revision Question 2', back: 'Concise verified answer.' }
                        ]
                    },
                    videoType: 'interactive',
                    videoUrl: '',
                    videoFile: null,
                    duration: '10',
                    completionRule: 'min_score',
                    xpPoints: 15,
                    isPreview: false,
                    isLive: false,
                },
                {
                    id: forumId,
                    title: `Exam Prep Q&A Discussion Forum`,
                    type: 'lesson',
                    lessonType: 'forum',
                    description: 'Ask final questions and help peers prepare.',
                    contentText: '',
                    interactiveConfig: {
                        activity_type: 'forum',
                        prompt: 'Post any remaining question from the course modules or share one study tip that helped you prepare.'
                    },
                    videoType: 'forum',
                    videoUrl: '',
                    videoFile: null,
                    duration: '10',
                    completionRule: 'view',
                    xpPoints: 5,
                    isPreview: false,
                    isLive: false,
                }
            ],
            quizzes: [
                {
                    id: quizId,
                    title: `Module ${startNum} Final Assessment Quiz`,
                    type: 'quiz',
                    description: 'Comprehensive mastery evaluation.',
                    passingScore: 70,
                    timeLimit: 25,
                    questions: [
                        {
                            id: base + 41,
                            question: 'Replace with a capstone multiple-choice question testing applied mastery.',
                            type: 'multiple-choice',
                            options: ['Correct applied answer', 'Plausible distractor A', 'Plausible distractor B', 'Plausible distractor C'],
                            correctAnswer: 0,
                            explanation: 'Explain why Option A is correct.',
                            marks: 2
                        }
                    ]
                }
            ],
            assignments: [],
            items: [
                { id: termsId, type: 'lesson' },
                { id: flashId, type: 'lesson' },
                { id: forumId, type: 'lesson' },
                { id: quizId, type: 'quiz' }
            ]
        });
    }

    renderTopics();
}

function addOutModuleTemplate() {
    applyCurriculumTemplate('out_full_module');
}

function renderTopics() {
    const container = $('#curriculumContainer');

    const expandedStates = {};
    topics.forEach(topic => {
        const topicCard = $(`.topic-card[data-topic-id="${topic.id}"]`);
        if (topicCard.length) {
            const topicBody = topicCard.find(`.topic-body[data-topic-body="${topic.id}"]`);
            expandedStates[topic.id] = topicBody.is(':visible');
        }
    });

    container.empty();

    Object.keys(contentSortableInstances).forEach(key => {
        const stillExists = topics.some(topic => String(topic.id) === key);
        if (!stillExists) {
            const instance = contentSortableInstances[key];
            if (instance && typeof instance.destroy === 'function') {
                instance.destroy();
            }
            delete contentSortableInstances[key];
        }
    });

    topics.forEach((topic, index) => {
        if (!Array.isArray(topic.items)) {
            topic.items = [];
        }

        const lockPill = topic.unlockRule && topic.unlockRule.type
            ? `<span style="background:#fef3c7;color:#92400e;font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;margin-right:6px;"><i class="fa-solid fa-lock me-1"></i>Conditional Unlock</span>`
            : '';
        const xpPill = `<span style="background:#eef2ff;color:#1e40af;font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;margin-right:6px;">${topic.xpPoints ?? 20} XP</span>`;
        const isTopicPaid = topic.isFree === false && parseFloat(topic.price || 0) > 0;
        const pricePill = isTopicPaid
            ? `<span style="background:#dcfce7;color:#166534;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;margin-right:6px;">Paid Module (${parseFloat(topic.price).toLocaleString()})</span>`
            : `<span style="background:#f1f5f9;color:#475569;font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;margin-right:6px;">Free Module</span>`;

        const topicHtml = `
            <div class="topic-card" data-topic-id="${topic.id}">
                <div class="topic-header">
                    <div class="topic-drag-handle">
                        <i class="fa-solid fa-grip-vertical"></i>
                    </div>
                    <input type="text" class="topic-title-input" value="${topic.title}" placeholder="Module Title (e.g. Module 1: Digital Literacy)" onchange="updateTopic(${topic.id}, 'title', this.value)">
                    <div class="topic-actions d-flex align-items-center">
                        ${pricePill}${lockPill}${xpPill}
                        <button type="button" class="topic-action-btn topic-action-rules" onclick="openRulesModal('topic', ${topic.id})" title="Rules, Completion &amp; Conditional Path">
                            <i class="fa-solid fa-sliders"></i>
                        </button>
                        <button type="button" class="topic-action-btn topic-action-copy" onclick="copyTopic(${topic.id})" title="Duplicate Module">
                            <i class="fa-solid fa-copy"></i>
                        </button>
                        <button type="button" class="topic-action-btn topic-action-delete" onclick="deleteTopic(${topic.id})" title="Delete Module">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                        <button type="button" class="topic-action-btn topic-action-collapse" onclick="toggleTopic(${topic.id})" title="Collapse / Expand Module">
                            <i class="fa-solid fa-chevron-${expandedStates[topic.id] === false ? 'down' : 'up'}" id="topic-chevron-${topic.id}"></i>
                        </button>
                    </div>
                </div>
                <div class="topic-body" data-topic-body="${topic.id}" style="display: ${expandedStates[topic.id] === false ? 'none' : 'block'};">
                    <div class="topic-description">
                        <textarea class="form-control" rows="2" placeholder="Module learning outcomes & overview..." onchange="updateTopic(${topic.id}, 'description', this.value)">${topic.description || ''}</textarea>
                    </div>
                    <div class="row g-2 mb-3 p-2 rounded border bg-light align-items-end">
                        <div class="col-md-3">
                            <label class="small fw-semibold mb-1 d-block">Module Access</label>
                            <select class="form-control form-control-sm" onchange="updateTopic(${topic.id}, 'isFree', this.value === '1'); if (this.value === '1') { updateTopic(${topic.id}, 'price', 0); } renderTopics();">
                                <option value="1" ${topic.isFree !== false ? 'selected' : ''}>Free Module</option>
                                <option value="0" ${topic.isFree === false ? 'selected' : ''}>Paid Module (Pay-Per-Topic)</option>
                            </select>
                        </div>
                        <div class="col-md-3" style="display: ${topic.isFree === false ? 'block' : 'none'};">
                            <label class="small fw-semibold mb-1 d-block">Module Price</label>
                            <input type="number" class="form-control form-control-sm" min="0" step="0.01" placeholder="e.g. 25000" value="${topic.price || ''}" onchange="updateTopic(${topic.id}, 'price', this.value)">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-semibold mb-1 d-block">Drip: Unlock After Days</label>
                            <input type="number" class="form-control form-control-sm" min="0" placeholder="Immediate (optional)" value="${topic.dripDays ?? ''}" onchange="updateTopic(${topic.id}, 'dripDays', this.value)">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-semibold mb-1 d-block">Drip: Unlock Date</label>
                            <input type="datetime-local" class="form-control form-control-sm" value="${topic.dripDate || ''}" onchange="updateTopic(${topic.id}, 'dripDate', this.value)">
                        </div>
                    </div>
                    <div class="topic-actions-row d-flex flex-wrap gap-2">
                        <button type="button" class="btn-add-content" onclick="addLesson(${topic.id}, 'rich_page')">
                            <i class="fa-solid fa-file-lines"></i> Sub-Topic (Rich)
                        </button>
                        <button type="button" class="btn-add-content" onclick="addLesson(${topic.id}, 'rustfs')" style="color:#0f766e;border-color:#0f766e;">
                            <i class="fa-solid fa-video"></i> Sub-Topic Video (HLS)
                        </button>
                        <button type="button" class="btn-add-content" onclick="addInteractiveActivity(${topic.id}, 'flashcards')" style="color:#013BA6;border-color:#013BA6;">
                            <i class="fa-solid fa-puzzle-piece"></i> Interactive (H5P)
                        </button>
                        <button type="button" class="btn-add-content" onclick="addQuiz(${topic.id})">
                            <i class="fa-solid fa-circle-question"></i> Self-Assessment Quiz
                        </button>
                        <button type="button" class="btn-add-content" onclick="addAssignment(${topic.id})">
                            <i class="fa-solid fa-clipboard-check"></i> Practical Activity
                        </button>
                        <button type="button" class="btn-add-content" onclick="addWorkspaceActivity(${topic.id}, 'forum', 'Module Discussion & Q&A')">
                            <i class="fa-solid fa-comments"></i> Discussion
                        </button>
                        <button type="button" class="btn-add-content" onclick="addWorkspaceActivity(${topic.id}, 'table', 'Key Terms & Study Matrix')">
                            <i class="fa-solid fa-table"></i> Data Table / Board
                        </button>
                        <button type="button" class="btn-add-content" onclick="addWorkspaceActivity(${topic.id}, 'checklist', 'Practical Skills Checklist')">
                            <i class="fa-solid fa-list-check"></i> Skills Checklist
                        </button>
                        <button type="button" class="btn-add-content" onclick="addLiveLesson(${topic.id})" style="background: rgba(229,62,62,0.08); color:#e53e3e; border-color:#e53e3e;">
                            <i class="fa-solid fa-circle" style="font-size:0.55rem;"></i> Live Class
                        </button>
                    </div>
                    <div class="topic-content-list" data-content-list="${topic.id}">
                        <!-- Content items will be added here -->
                    </div>
                    <div class="topic-footer">
                        <button type="button" class="btn-ok" onclick="saveTopic(${topic.id})">Ok</button>
                    </div>
                </div>
            </div>
        `;
        container.append(topicHtml);

        renderTopicContent(topic.id);
    });

    initialiseTopicSortable();
}

function updateTopic(topicId, field, value) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        topic[field] = value;
    }
}

function deleteTopic(topicId) {
    topics = topics.filter(t => t.id !== topicId);
    renderTopics();
}

function copyTopic(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const idMap = {
            lesson: {},
            quiz: {},
            assignment: {}
        };

        let copySeq = 1;
        const cloneCollection = (collection, typeKey) => {
            return (collection || []).map(item => {
                const newId = Date.now() + (copySeq++);
                idMap[typeKey][item.id] = newId;
                return {
                    ...item,
                    id: newId,
                    type: typeKey
                };
            });
        };

        const newTopic = {
            id: Date.now(),
            title: `${topic.title} (Copy)`,
            description: topic.description || '',
            lessons: cloneCollection(topic.lessons, 'lesson'),
            quizzes: cloneCollection(topic.quizzes, 'quiz'),
            assignments: cloneCollection(topic.assignments, 'assignment'),
            items: []
        };

        newTopic.items = (topic.items || []).map(ref => {
            const mappedId = idMap[ref.type] ? idMap[ref.type][ref.id] : null;
            if (!mappedId) {
                return null;
            }
            return {
                id: mappedId,
                type: ref.type
            };
        }).filter(Boolean);

        initialiseTopicItemsFromChildren(newTopic);
        topics.push(newTopic);
        renderTopics();
    }
}

function toggleTopic(topicId) {
    const body = $(`.topic-body[data-topic-body="${topicId}"]`);
    const chev = $(`#topic-chevron-${topicId}`);
    body.slideToggle(200, function () {
        if (chev.length) {
            chev.toggleClass('fa-chevron-up', body.is(':visible'))
                .toggleClass('fa-chevron-down', !body.is(':visible'));
        }
    });
}

function addLesson(topicId, mode = 'url') {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const lessonId = Date.now();
        const isRich = mode === 'rich_page';
        const isRustfs = mode === 'rustfs' || mode === 'upload';
        topic.lessons.push({
            id: lessonId,
            title: isRich ? 'Sub-Topic: New Content' : (isRustfs ? 'Sub-Topic: New Video' : 'Sub-Topic: New Lesson'),
            type: 'lesson',
            lessonType: isRich ? 'rich_page' : (isRustfs ? 'video' : 'video'),
            description: '',
            contentText: isRich ? '<p>Start authoring structured content, comparison tables, code blocks, or study attachments...</p>' : '',
            interactiveConfig: null,
            videoType: isRich ? 'rich_page' : (isRustfs ? 'rustfs' : 'url'),
            videoUrl: '',
            videoFile: null,
            duration: '10',
            completionRule: isRich ? 'view' : 'manual',
            xpPoints: 10,
            isPreview: false,
            isLive: false,
        });
        topic.items.push({ id: lessonId, type: 'lesson' });
        renderTopicContent(topicId);
        setTimeout(() => {
            if (isRich) {
                openRichLessonModal(topicId, lessonId);
            } else {
                toggleContentEdit(topicId, lessonId, 'lesson');
            }
        }, 100);
    }
}

function addInteractiveActivity(topicId, activityFormat = 'flashcards') {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;
    const lessonId = Date.now();
    topic.lessons.push({
        id: lessonId,
        title: 'Interactive Learning Activity',
        type: 'lesson',
        lessonType: 'interactive',
        description: 'Interactive activity with automatic mastery tracking.',
        contentText: '',
        interactiveConfig: {
            activity_type: activityFormat,
            cards: [{ front: 'Key Concept', back: 'Clear definition and example' }]
        },
        videoType: 'interactive',
        videoUrl: '',
        videoFile: null,
        duration: '10',
        completionRule: 'min_score',
        xpPoints: 20,
        isPreview: false,
        isLive: false,
    });
    topic.items.push({ id: lessonId, type: 'lesson' });
    renderTopicContent(topicId);
    setTimeout(() => openInteractiveActivityModal(topicId, lessonId), 100);
}

function addWorkspaceActivity(topicId, wsType = 'forum', defaultTitle = 'Collaborative Activity') {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;
    const lessonId = Date.now();
    const defaultCfg = wsType === 'checklist'
        ? { activity_type: 'checklist', items: ['Review lesson readings', 'Complete practical drill', 'Verify module checkpoint'] }
        : wsType === 'table'
            ? { activity_type: 'table', columns: ['Topic / Item', 'Observation', 'Action'], rows: [['Example Entry', 'Baseline checked', 'Proceed to next step']] }
            : wsType === 'board'
                ? { activity_type: 'board', columns: ['Ideas', 'In Progress', 'Verified'], notes: [{ column: 'Ideas', text: 'Share key insight here' }] }
                : { activity_type: 'forum', prompt: 'Discuss core concepts, questions, and real-world applications for this module.' };

    topic.lessons.push({
        id: lessonId,
        title: defaultTitle,
        type: 'lesson',
        lessonType: wsType,
        description: defaultCfg.prompt || defaultTitle,
        contentText: '',
        interactiveConfig: defaultCfg,
        videoType: wsType,
        videoUrl: '',
        videoFile: null,
        duration: '10',
        completionRule: 'view',
        xpPoints: 15,
        isPreview: false,
        isLive: false,
    });
    topic.items.push({ id: lessonId, type: 'lesson' });
    renderTopicContent(topicId);
    setTimeout(() => openInteractiveActivityModal(topicId, lessonId), 100);
}

function addLiveLesson(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const lessonId = Date.now();
        topic.lessons.push({
            id: lessonId,
            title: 'New Live Lesson',
            type: 'lesson',
            description: '',
            videoType: 'live',
            videoUrl: '',
            videoFile: null,
            duration: '',
            isPreview: false,
            isLive: true,
        });
        topic.items.push({ id: lessonId, type: 'lesson' });
        renderTopicContent(topicId);
        setTimeout(() => toggleContentEdit(topicId, lessonId, 'lesson'), 100);
    }
}

function addQuiz(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const quizId = Date.now();
        topic.quizzes.push({
            id: quizId,
            title: 'Self-Assessment Quiz',
            type: 'quiz',
            description: '',
            questions: [],
            passingScore: 60,
            timeLimit: ''
        });
        topic.items.push({ id: quizId, type: 'quiz' });
        renderTopicContent(topicId);
        setTimeout(() => toggleContentEdit(topicId, quizId, 'quiz'), 100);
    }
}

function addAssignment(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const assignmentId = Date.now();
        topic.assignments.push({
            id: assignmentId,
            title: 'Practical Activity',
            type: 'assignment',
            description: '',
            instructions: '',
            attachments: []
        });
        topic.items.push({ id: assignmentId, type: 'assignment' });
        renderTopicContent(topicId);
        setTimeout(() => toggleContentEdit(topicId, assignmentId, 'assignment'), 100);
    }
}

function renderTopicContent(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const container = $(`.topic-content-list[data-content-list="${topicId}"]`);
    container.empty();

    ensureTopicItems(topic);

    topic.items.forEach(itemReference => {
        const item = findTopicItemByReference(topic, itemReference);
        if (!item) {
            return;
        }

        const lType = item.lessonType || item.videoType || 'url';
        const icon = item.type === 'quiz'
            ? 'fa-question-circle'
            : item.type === 'assignment'
                ? 'fa-file-alt'
                : (lType === 'interactive' || lType === 'moodle')
                    ? 'fa-puzzle-piece'
                    : lType === 'forum'
                        ? 'fa-comments'
                        : (lType === 'table' || lType === 'board')
                            ? 'fa-table'
                            : lType === 'checklist'
                                ? 'fa-list-check'
                                : lType === 'rich_page'
                                    ? 'fa-file-lines'
                                    : (item.videoType === 'live' ? 'fa-broadcast-tower' : 'fa-play-circle');
        const isExpanded = item.expanded || false;

        let optionsHtml = '';
        if (item.type === 'lesson') {
            const videoType = item.videoType || 'url';
            const lessonType = item.lessonType || videoType || 'video';
            const isLive = videoType === 'live';
            const isMoodle = videoType === 'moodle';
            const isInteractive = videoType === 'interactive' || ['interactive', 'forum', 'table', 'board', 'checklist'].includes(lessonType);
            const isRichPage = videoType === 'rich_page' || lessonType === 'rich_page';
            const isUpload = videoType === 'upload' || videoType === 'rustfs';
            const liveBadge = isLive
                ? `<span style="display:inline-block;background:#e53e3e;color:#fff;font-size:0.65rem;font-weight:700;padding:2px 7px;border-radius:4px;margin-left:8px;letter-spacing:0.5px;vertical-align:middle;">LIVE</span>`
                : isInteractive
                    ? `<span style="display:inline-block;background:#013BA6;color:#F4ED2D;font-size:0.65rem;font-weight:700;padding:2px 7px;border-radius:4px;margin-left:8px;letter-spacing:0.5px;vertical-align:middle;">${lessonType.toUpperCase()}</span>`
                    : isMoodle
                        ? `<span style="display:inline-block;background:#013BA6;color:#F4ED2D;font-size:0.65rem;font-weight:700;padding:2px 7px;border-radius:4px;margin-left:8px;letter-spacing:0.5px;vertical-align:middle;">INTERACTIVE LAB</span>`
                        : isRichPage
                            ? `<span style="display:inline-block;background:#4f46e5;color:#fff;font-size:0.65rem;font-weight:700;padding:2px 7px;border-radius:4px;margin-left:8px;letter-spacing:0.5px;vertical-align:middle;">RICH LESSON</span>`
                            : (videoType === 'rustfs' || (item.storageDisk && item.storageDisk.startsWith('rustfs')))
                                ? `<span style="display:inline-block;background:#0f766e;color:#fff;font-size:0.65rem;font-weight:700;padding:2px 7px;border-radius:4px;margin-left:8px;letter-spacing:0.5px;vertical-align:middle;">ADAPTIVE VIDEO${item.hlsStatus === 'ready' ? ' · HLS' : ''}</span>`
                                : '';
            optionsHtml = `
                <div class="content-item-options" style="display: ${isExpanded ? 'block' : 'none'};">
                    <div class="d-flex flex-wrap gap-2 mt-3 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openRichLessonModal(${topicId}, ${item.id})">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Open Rich Content &amp; Table Editor
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-info" onclick="openInteractiveActivityModal(${topicId}, ${item.id})">
                            <i class="fa-solid fa-puzzle-piece me-1"></i> Configure Interactive / Workspace
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="openRulesModal('item', ${topicId}, ${item.id}, 'lesson')">
                            <i class="fa-solid fa-sliders me-1"></i> Rules (${item.completionRule || 'manual'} · ${item.xpPoints ?? 10} XP)
                        </button>
                    </div>
                    <div class="form-group" style="margin-top: 10px;">
                        <label>Short Summary / Notes</label>
                        <textarea class="form-control" rows="2" placeholder="Lesson summary..." onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'description', this.value)">${item.description || ''}</textarea>
                    </div>
                    <div class="form-group" style="margin-top: 15px;">
                        <label>Delivery / Activity Type</label>
                        <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
                            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 13px;">
                                <input type="radio" name="videoType-${item.id}" value="rich_page" ${isRichPage ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'videoType', 'rich_page'); updateContentItem(${topicId}, ${item.id}, 'lesson', 'lessonType', 'rich_page'); renderTopicContent(${topicId});" style="width: 16px; height: 16px; cursor: pointer; margin: 0;">
                                <span style="color:#4f46e5;font-weight:600;">Rich Lesson Page</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 13px;">
                                <input type="radio" name="videoType-${item.id}" value="url" ${videoType === 'url' ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'videoType', 'url'); updateContentItem(${topicId}, ${item.id}, 'lesson', 'lessonType', 'video'); renderTopicContent(${topicId});" style="width: 16px; height: 16px; cursor: pointer; margin: 0;">
                                <span>Direct Stream URL (.mp4 / .m3u8)</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 13px;">
                                <input type="radio" name="videoType-${item.id}" value="upload" ${isUpload ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'videoType', 'rustfs'); updateContentItem(${topicId}, ${item.id}, 'lesson', 'lessonType', 'video'); renderTopicContent(${topicId});" style="width: 16px; height: 16px; cursor: pointer; margin: 0;">
                                <span style="color:#0f766e;font-weight:600;">Upload Video (Adaptive HLS)</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 13px;">
                                <input type="radio" name="videoType-${item.id}" value="interactive" ${isInteractive ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'videoType', 'interactive'); updateContentItem(${topicId}, ${item.id}, 'lesson', 'lessonType', 'interactive'); renderTopicContent(${topicId});" style="width: 16px; height: 16px; cursor: pointer; margin: 0;">
                                <span style="color:#013BA6;font-weight:600;">Interactive (H5P / Workspace)</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 13px;">
                                <input type="radio" name="videoType-${item.id}" value="moodle" ${isMoodle ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'videoType', 'moodle'); updateContentItem(${topicId}, ${item.id}, 'lesson', 'lessonType', 'interactive'); renderTopicContent(${topicId});" style="width: 16px; height: 16px; cursor: pointer; margin: 0;">
                                <span>Interactive Library Picker</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 13px;">
                                <input type="radio" name="videoType-${item.id}" value="live" ${isLive ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'videoType', 'live'); updateContentItem(${topicId}, ${item.id}, 'lesson', 'lessonType', 'live'); updateContentItem(${topicId}, ${item.id}, 'lesson', 'isLive', true); renderTopicContent(${topicId});" style="width: 16px; height: 16px; cursor: pointer; margin: 0;">
                                <span style="color:#e53e3e;font-weight:600;">Live Classroom</span>
                            </label>
                        </div>
                        ${isLive ? `
                            <div style="padding:12px 16px;background:rgba(229,62,62,0.08);border:1px dashed #e53e3e;border-radius:8px;">
                                <p style="margin:0;color:#e53e3e;font-size:13px;font-weight:600;"><i class="fa-solid fa-circle" style="font-size:0.55rem;margin-right:6px;"></i> Live Classroom Session</p>
                                <p style="margin:4px 0 0;color:#555;font-size:12px;">Schedule a live classroom from <a href="${(window.courseBuilderRoutes && window.courseBuilderRoutes.liveClasses) || (appBaseUrl + (window.isAdminBuilder ? '/admin/live-classes' : '/instructor/live-classes'))}" target="_blank">Live Classes</a> or launch via the branded classroom theater.</p>
                            </div>
                        ` : isInteractive ? `
                            <div style="padding:12px 16px;background:rgba(1,59,166,0.06);border:1px solid rgba(1,59,166,0.22);border-radius:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                                <div class="small">
                                    <strong style="color:#013BA6;">Native Interactive Activity:</strong> ${(item.interactiveConfig && item.interactiveConfig.activity_type) ? item.interactiveConfig.activity_type.toUpperCase() : (lessonType || 'FLASHCARDS').toUpperCase()}
                                    <span class="text-muted ms-2">Renders natively for learners with automatic score &amp; completion tracking.</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-primary" onclick="openInteractiveActivityModal(${topicId}, ${item.id})">Edit Activity</button>
                            </div>
                        ` : isRichPage ? `
                            <div style="padding:12px 16px;background:rgba(79,70,229,0.06);border:1px solid rgba(79,70,229,0.22);border-radius:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                                <div class="small">
                                    <strong style="color:#4f46e5;">Rich Content Page:</strong> ${item.contentText ? `${item.contentText.replace(/<[^>]*>/g, '').slice(0, 90)}...` : 'No formatted rich content yet.'}
                                </div>
                                <button type="button" class="btn btn-sm btn-primary" onclick="openRichLessonModal(${topicId}, ${item.id})">Launch Rich Editor</button>
                            </div>
                        ` : isMoodle ? `
                            <div style="padding:14px 16px;background:rgba(1,59,166,0.06);border:1px solid rgba(1,59,166,0.25);border-radius:8px;">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:8px;flex-wrap:wrap;">
                                    <span style="font-size:13px;font-weight:700;color:#013BA6;"><i class="fa-solid fa-puzzle-piece" style="margin-right:6px;"></i>Link Interactive H5P / SCORM / Puzzle Activity</span>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="loadMoodleCoursesForLesson(${topicId}, ${item.id})">
                                        <i class="fa-solid fa-rotate"></i> Browse Interactive Library
                                    </button>
                                </div>
                                <div id="moodle-picker-${item.id}" style="margin-bottom:10px;"></div>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:8px;">
                                    <div>
                                        <label style="font-size:12px;">Module Container ID</label>
                                        <input type="number" class="form-control" min="1" placeholder="e.g. 2" value="${item.moodleCourseId || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'moodleCourseId', this.value)">
                                    </div>
                                    <div>
                                        <label style="font-size:12px;">Activity ID (Optional)</label>
                                        <input type="number" class="form-control" min="1" placeholder="e.g. 14" value="${item.moodleCmid || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'moodleCmid', this.value)">
                                    </div>
                                </div>
                                <div>
                                    <label style="font-size:12px;">Activity Launch Endpoint (Optional)</label>
                                    <input type="url" class="form-control" placeholder="/mod/h5pactivity/view.php?id=..." value="${item.moodleLaunchUrl || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'moodleLaunchUrl', this.value)">
                                </div>
                            </div>
                        ` : videoType === 'url' ? `
                            <input type="url" class="form-control" placeholder="https://.../lecture.mp4 or .m3u8 (Sovereign direct stream)" value="${item.videoUrl || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'videoUrl', this.value)">
                            <small class="text-muted d-block mt-1">External YouTube/Vimeo embeds are disabled; use Upload Video (Adaptive HLS) or a direct sovereign .mp4 / .m3u8 stream URL.</small>
                        ` : `
                            <div class="file-upload-area">
                                <input type="file" class="file-upload-input" id="lesson-video-${item.id}" accept="video/*" style="display: none;" onchange="handleVideoUpload(${topicId}, ${item.id}, this.files)">
                                <div class="video-upload-dropzone"
                                     onclick="document.getElementById('lesson-video-${item.id}').click()"
                                     ondragover="event.preventDefault(); event.stopPropagation(); this.style.borderColor='var(--theme)'; this.style.background='#f0f7ff';"
                                     ondragleave="event.preventDefault(); event.stopPropagation(); this.style.borderColor=''; this.style.background='';"
                                     ondrop="event.preventDefault(); event.stopPropagation(); this.style.borderColor=''; this.style.background=''; handleVideoUpload(${topicId}, ${item.id}, event.dataTransfer.files)">
                                    <i class="fa-solid fa-video"></i>
                                    <p>Upload lecture video (Adaptive Media Vault)</p>
                                    <small>MP4, AVI, MOV, WEBM, MKV (Max 512MB) — uploads immediately in chunks &amp; queues adaptive 360p/480p/720p HLS</small>
                                    ${item.videoUpload && item.videoUpload.status === 'uploading' ? `
                                        <div style="margin-top: 10px; width: 100%; max-width: 420px; margin-left: auto; margin-right: auto;">
                                            <div style="font-size: 12px; font-weight: 600; color: var(--theme); margin-bottom: 4px;">
                                                <i class="fa-solid fa-spinner fa-spin me-1"></i> Uploading ${item.videoUpload.name} (<span id="video-upload-pct-${item.id}">${item.videoUpload.percent}</span>%)
                                            </div>
                                            <div style="height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden;">
                                                <div id="video-upload-bar-${item.id}" style="height: 100%; width: ${item.videoUpload.percent}%; background: var(--theme); transition: width 0.15s ease;"></div>
                                            </div>
                                        </div>
                                    ` : item.videoUpload && item.videoUpload.status === 'error' ? `
                                        <div style="margin-top: 10px; color: #dc2626; font-weight: 600; font-size: 13px;">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i> ${item.videoUpload.name} — ${item.videoUpload.error || 'Upload failed'} (Click or drop to retry)
                                        </div>
                                    ` : item.videoPath ? `
                                        <div style="margin-top: 10px; color: #15803d; font-weight: 600; font-size: 13px;">
                                            <i class="fa-solid fa-circle-check me-1"></i> ${item.uploadedFileName ? `${item.uploadedFileName} — Uploaded` : 'Media Stored'} (${item.storageDisk || 'rustfs_media'}) · HLS: <span id="builder-hls-status-${item.id}">${item.hlsStatus || 'pending'}</span>${(Number.isInteger(Number(item.id)) && Number(item.id) > 0 && Number(item.id) < 100000000000) ? ` <button type="button" onclick="event.stopPropagation(); retranscodeBuilderLesson(${item.id})" class="btn btn-xs btn-outline-secondary" style="margin-left:8px;padding:2px 8px;font-size:11px;">Re-transcode HLS</button>` : ''}
                                        </div>
                                    ` : (item.videoFile ? `<div style="margin-top: 10px; color: var(--theme); font-weight: 600;">${item.videoFile.name} (Queued)</div>` : '')}
                                </div>
                            </div>
                        `}
                    </div>
                    <div class="form-group" style="margin-top: 12px;">
                        <label>Study Files &amp; Lesson Attachments (PDF, DOCX, PPTX, ZIP)</label>
                        <div class="file-upload-area">
                            <input type="file" id="lesson-attachments-${item.id}" multiple style="display:none;" onchange="handleLessonAttachments(${topicId}, ${item.id}, this.files)">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('lesson-attachments-${item.id}').click()">
                                <i class="fa-solid fa-paperclip"></i> Attach Course Files
                            </button>
                            ${Array.isArray(item.attachments) && item.attachments.length > 0 ? `
                                <div style="margin-top:8px;">
                                    ${item.attachments.map((att, aIdx) => `
                                        <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;margin-top:4px;font-size:13px;">
                                            <span><i class="fa-solid fa-file text-primary me-1"></i> ${att.name || 'Study File'}</span>
                                            <button type="button" onclick="removeLessonAttachment(${topicId}, ${item.id}, ${aIdx})" class="btn btn-xs btn-outline-danger" style="padding:2px 6px;font-size:11px;"><i class="fa-solid fa-times"></i></button>
                                        </div>
                                    `).join('')}
                                </div>
                            ` : ''}
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Duration (minutes)</label>
                            <input type="number" class="form-control" placeholder="0" min="0" value="${item.duration || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'duration', this.value)">
                        </div>
                        <div class="form-group">
                            <label>Drip: Unlock After Days</label>
                            <input type="number" class="form-control" placeholder="Optional" min="0" value="${item.dripDays ?? ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'dripDays', this.value)">
                        </div>
                        <div class="form-group">
                            <label>Drip: Unlock Date</label>
                            <input type="datetime-local" class="form-control" value="${item.dripDate || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'dripDate', this.value)">
                        </div>
                    </div>
                    <div class="form-group d-flex flex-wrap gap-4">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" ${item.isPreview ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'isPreview', this.checked)" style="width: 18px; height: 18px; cursor: pointer; margin: 0;">
                            <span>Preview Lesson (Public Sample)</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" ${item.isFree ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'isFree', this.checked)" style="width: 18px; height: 18px; cursor: pointer; margin: 0;">
                            <span>Free Lesson (Unlock Inside Paid Module)</span>
                        </label>
                    </div>
                </div>
            `;
        } else if (item.type === 'quiz') {
            if (!item.questions) item.questions = [];
            optionsHtml = `
                <div class="content-item-options" style="display: ${isExpanded ? 'block' : 'none'};">
                    <div class="form-group" style="margin-top: 15px;">
                        <label>Description</label>
                        <textarea class="form-control" rows="3" placeholder="Quiz description..." onchange="updateContentItem(${topicId}, ${item.id}, 'quiz', 'description', this.value)">${item.description || ''}</textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Passing Score (%)</label>
                            <input type="number" class="form-control" placeholder="60" min="0" max="100" value="${item.passingScore || 60}" onchange="updateContentItem(${topicId}, ${item.id}, 'quiz', 'passingScore', this.value)">
                        </div>
                        <div class="form-group">
                            <label>Time Limit (minutes)</label>
                            <input type="number" class="form-control" placeholder="Unlimited" min="0" value="${item.timeLimit || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'quiz', 'timeLimit', this.value)">
                        </div>
                        <div class="form-group">
                            <label>Max Attempts</label>
                            <input type="number" class="form-control" placeholder="3" min="1" max="50" value="${item.maxAttempts || 3}" onchange="updateContentItem(${topicId}, ${item.id}, 'quiz', 'maxAttempts', this.value)">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 align-items-center mt-2">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;margin:0;">
                            <input type="checkbox" ${item.shuffleQuestions !== false ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'quiz', 'shuffleQuestions', this.checked)" style="width:16px;height:16px;margin:0;">
                            <span>Shuffle Questions Automatically</span>
                        </label>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="openRulesModal('item', ${topicId}, ${item.id}, 'quiz')">
                            <i class="fa-solid fa-sliders me-1"></i> Rules (${item.completionRule || 'pass_grade'} · ${item.xpPoints ?? 25} XP)
                        </button>
                    </div>
                    <div class="form-row" style="margin-top: 10px;">
                        <div class="form-group">
                            <label>Link Question Bank (Optional Randomized Pool)</label>
                            <div class="d-flex gap-2">
                                <input type="number" class="form-control" placeholder="Bank ID (optional)" min="1" value="${item.questionBankId || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'quiz', 'questionBankId', this.value)">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="loadQuestionBanksIntoQuiz(${topicId}, ${item.id}, 'qb-select-${item.id}')" title="Browse Question Banks"><i class="fa-solid fa-database"></i></button>
                            </div>
                            <div id="qb-select-${item.id}" style="margin-top:6px;"></div>
                        </div>
                        <div class="form-group">
                            <label>Random Questions to Draw</label>
                            <input type="number" class="form-control" placeholder="e.g. 10" min="1" max="100" value="${item.randomQuestionsCount || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'quiz', 'randomQuestionsCount', this.value)">
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <label style="margin: 0; font-weight: 600;">Questions</label>
                            <button type="button" class="btn-add-question" onclick="addQuestion(${topicId}, ${item.id})" style="padding: 6px 12px; font-size: 13px; background: var(--theme); color: white; border: none; border-radius: 6px; cursor: pointer;">
                                <i class="fa-solid fa-plus"></i> Add Question
                            </button>
                        </div>
                        <div class="questions-list">
                            ${item.questions.length === 0 ? '<p style="color: var(--text); opacity: 0.6; font-size: 14px; padding: 10px; text-align: center; background: rgba(108, 112, 111, 0.05); border-radius: 6px;">No questions added yet. Click "Add Question" to get started.</p>' : item.questions.map((q, index) => renderQuestion(q, index + 1, topicId, item.id)).join('')}
                        </div>
                    </div>
                </div>
            `;
        } else if (item.type === 'assignment') {
            if (!item.attachments) item.attachments = [];
            if (!Array.isArray(item.rubric)) item.rubric = [];
            optionsHtml = `
                <div class="content-item-options" style="display: ${isExpanded ? 'block' : 'none'};">
                    <div class="d-flex justify-content-end mt-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="openRulesModal('item', ${topicId}, ${item.id}, 'assignment')">
                            <i class="fa-solid fa-sliders me-1"></i> Rules (${item.completionRule || 'submit'} · ${item.xpPoints ?? 30} XP)
                        </button>
                    </div>
                    <div class="form-group" style="margin-top: 10px;">
                        <label>Description</label>
                        <textarea class="form-control" rows="3" placeholder="Assignment description..." onchange="updateContentItem(${topicId}, ${item.id}, 'assignment', 'description', this.value)">${item.description || ''}</textarea>
                    </div>
                    <div class="form-group">
                        <label>Instructions</label>
                        <textarea class="form-control" rows="4" placeholder="Detailed instructions for students..." onchange="updateContentItem(${topicId}, ${item.id}, 'assignment', 'instructions', this.value)">${item.instructions || ''}</textarea>
                    </div>
                    <div class="form-group border rounded p-2 bg-light mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="mb-0 small font-weight-bold"><i class="fa-solid fa-table-cells me-1 text-primary"></i>Grading Rubric Grid (Max Score: ${item.maxScore || 100} pts)</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="number" class="form-control form-control-sm" style="width:90px;" min="1" max="1000" value="${item.maxScore || 100}" onchange="updateContentItem(${topicId}, ${item.id}, 'assignment', 'maxScore', this.value)" title="Max Score">
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="addRubricRow(${topicId}, ${item.id})"><i class="fa-solid fa-plus me-1"></i>Criterion</button>
                            </div>
                        </div>
                        ${item.rubric.length === 0 ? '<div class="small text-muted">No rubric criteria yet. Click "+ Criterion" to add structured grading criteria.</div>' : `
                            <table class="table table-sm table-bordered bg-white mb-0">
                                <thead><tr class="small"><th>Criterion</th><th style="width:90px;">Points</th><th>Expectation / Level Description</th><th style="width:45px;"></th></tr></thead>
                                <tbody>
                                    ${item.rubric.map((row, rIdx) => `
                                        <tr>
                                            <td><input type="text" class="form-control form-control-sm" value="${(row.criterion || '').replace(/"/g, '&quot;')}" onchange="updateRubricRow(${topicId}, ${item.id}, ${rIdx}, 'criterion', this.value)" placeholder="e.g. Technical Execution"></td>
                                            <td><input type="number" class="form-control form-control-sm" min="0" value="${row.points ?? 25}" onchange="updateRubricRow(${topicId}, ${item.id}, ${rIdx}, 'points', this.value)"></td>
                                            <td><input type="text" class="form-control form-control-sm" value="${(row.description || '').replace(/"/g, '&quot;')}" onchange="updateRubricRow(${topicId}, ${item.id}, ${rIdx}, 'description', this.value)" placeholder="Grading standard..."></td>
                                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="removeRubricRow(${topicId}, ${item.id}, ${rIdx})"><i class="fa-solid fa-times"></i></button></td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        `}
                    </div>
                    <div class="form-group">
                        <label>Assignment Files</label>
                        <div class="file-upload-area">
                            <input type="file" class="file-upload-input" id="assignment-file-${item.id}" multiple style="display: none;" onchange="handleAssignmentFiles(${topicId}, ${item.id}, this.files)">
                            <div class="file-upload-dropzone" onclick="document.getElementById('assignment-file-${item.id}').click()">
                                <i class="fa-solid fa-cloud-upload"></i>
                                <p>Click to upload files or drag and drop</p>
                                <small>PDF, DOC, PPT, ZIP (Max 10MB per file)</small>
                            </div>
                            ${item.attachments.length > 0 ? `
                                <div class="uploaded-files-list" style="margin-top: 12px;">
                                    ${item.attachments.map((file, idx) => `
                                        <div class="uploaded-file-item" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: rgba(108, 112, 111, 0.05); border-radius: 6px; margin-top: 8px;">
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <i class="fa-solid fa-file" style="color: var(--theme);"></i>
                                                <span style="font-size: 14px; color: var(--header);">${file.name || 'File ' + (idx + 1)}</span>
                                            </div>
                                            <button type="button" onclick="removeAssignmentFile(${topicId}, ${item.id}, ${idx})" style="background: #ef4444; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px;">
                                                <i class="fa-solid fa-times"></i>
                                            </button>
                                        </div>
                                    `).join('')}
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
        }

        const itemHtml = `
            <div class="content-item" data-item-id="${item.id}" data-item-type="${item.type}">
                <div class="content-item-header">
                    <i class="fa-solid fa-grip-vertical content-drag-handle" style="cursor: grab; color: #94a3b8; margin-right: 4px;" title="Drag to reorder"></i>
                    <i class="fa-solid ${icon} content-type-icon"></i>
                    <input type="text" class="content-item-title" value="${item.title}" placeholder="${item.type} title" onchange="updateContentItem(${topicId}, ${item.id}, '${item.type}', 'title', this.value)">
                    <div class="content-item-actions">
                        <button type="button" class="content-action-btn content-action-rules" onclick="openRulesModal('item', ${topicId}, ${item.id}, '${item.type}')" title="Completion Rules &amp; XP">
                            <i class="fa-solid fa-sliders"></i>
                        </button>
                        <button type="button" class="content-action-btn content-action-edit" onclick="toggleContentEdit(${topicId}, ${item.id}, '${item.type}')" title="${isExpanded ? 'Collapse Editor' : 'Edit / Expand Item'}">
                            <i class="fa-solid fa-${isExpanded ? 'chevron-up' : 'pen-to-square'}"></i>
                        </button>
                        <button type="button" class="content-action-btn content-action-delete" onclick="deleteContentItem(${topicId}, ${item.id}, '${item.type}')" title="Delete Item">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                ${optionsHtml}
            </div>
        `;
        container.append(itemHtml);
    });

    initialiseContentSortable(topicId);
}

function updateContentItem(topicId, itemId, type, field, value) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    let item;
    if (type === 'lesson') {
        item = topic.lessons.find(l => l.id === itemId);
    } else if (type === 'quiz') {
        item = topic.quizzes.find(q => q.id === itemId);
    } else if (type === 'assignment') {
        item = topic.assignments.find(a => a.id === itemId);
    }

    if (item) {
        item[field] = value;
    }
}

function toggleContentEdit(topicId, itemId, type) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    let item;
    if (type === 'lesson') {
        item = topic.lessons.find(l => l.id === itemId);
    } else if (type === 'quiz') {
        item = topic.quizzes.find(q => q.id === itemId);
    } else if (type === 'assignment') {
        item = topic.assignments.find(a => a.id === itemId);
    }

    if (item) {
        item.expanded = !item.expanded;
        renderTopicContent(topicId);
    }
}

function deleteContentItem(topicId, itemId, type) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        if (type === 'lesson') {
            topic.lessons = topic.lessons.filter(l => l.id !== itemId);
        } else if (type === 'quiz') {
            topic.quizzes = topic.quizzes.filter(q => q.id !== itemId);
        } else {
            topic.assignments = topic.assignments.filter(a => a.id !== itemId);
        }
        topic.items = (topic.items || []).filter(ref => !(ref.id === itemId && ref.type === type));
        renderTopicContent(topicId);
    }
}

function saveTopic(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const topicCard = $(`.topic-card[data-topic-id="${topicId}"]`);
    const topicTitleInput = topicCard.find('.topic-title-input');
    const topicTitle = topicTitleInput.val() || topic.title;

    if (!topicTitle || topicTitle.trim() === '') {
        alert('Please enter a topic title');
        topicTitleInput.focus();
        return;
    }

    topic.title = topicTitle.trim();

    topicCard.find(`.topic-body[data-topic-body="${topicId}"]`).slideUp(300);

    topicCard.css('border', '2px solid var(--theme)');
    setTimeout(() => {
        topicCard.css('border', '1px solid rgba(108, 112, 111, 0.1)');
    }, 2000);
}

// Quiz Question Functions
function addQuestion(topicId, quizId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const quiz = topic.quizzes.find(q => q.id === quizId);
    if (!quiz) return;

    if (!quiz.questions) quiz.questions = [];

    const questionId = Date.now();
    quiz.questions.push({
        id: questionId,
        question: '',
        type: 'multiple-choice',
        options: ['', '', '', ''],
        correctAnswer: 0
    });

    quiz.expanded = true;
    renderTopicContent(topicId);
}

function renderQuestion(question, index, topicId, quizId) {
    const qType = question.type || 'multiple-choice';
    const matchingPairs = qType === 'matching'
        ? (Array.isArray(question.options) && question.options.length ? question.options : [{ prompt: '', match: '' }, { prompt: '', match: '' }])
        : [];
    return `
        <div class="question-item" style="background: rgba(108, 112, 111, 0.05); padding: 15px; border-radius: 8px; margin-bottom: 10px; border: 1px solid rgba(108, 112, 111, 0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <strong style="color: var(--header);">Question ${index}</strong>
                <div class="d-flex align-items-center gap-2">
                    <input type="number" class="form-control form-control-sm" style="width:76px;" min="1" value="${question.marks || 1}" onchange="updateQuestion(${topicId}, ${quizId}, ${question.id}, 'marks', this.value)" title="Marks">
                    <button type="button" onclick="deleteQuestion(${topicId}, ${quizId}, ${question.id})" style="background: #ef4444; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px;">
                        <i class="fa-solid fa-trash"></i> Delete
                    </button>
                </div>
            </div>
            <div class="form-group">
                <label>Question Text</label>
                <input type="text" class="form-control" placeholder="Enter your question..." value="${(question.question || '').replace(/"/g, '&quot;')}" onchange="updateQuestion(${topicId}, ${quizId}, ${question.id}, 'question', this.value)">
            </div>
            <div class="form-group">
                <label>Question Type</label>
                <select class="form-control" onchange="updateQuestionType(${topicId}, ${quizId}, ${question.id}, this.value)">
                    <option value="multiple-choice" ${qType === 'multiple-choice' ? 'selected' : ''}>Multiple Choice</option>
                    <option value="true-false" ${qType === 'true-false' ? 'selected' : ''}>True / False</option>
                    <option value="matching" ${qType === 'matching' ? 'selected' : ''}>Matching Pairs</option>
                    <option value="short-answer" ${qType === 'short-answer' ? 'selected' : ''}>Short Answer (Auto-Graded)</option>
                    <option value="essay" ${qType === 'essay' ? 'selected' : ''}>Essay / Open Response</option>
                </select>
            </div>
            ${qType === 'multiple-choice' || qType === 'true-false' ? `
                <div class="form-group">
                    <label>Options ${qType === 'true-false' ? '(Select Correct Answer)' : ''}</label>
                    ${(qType === 'true-false' ? ['True', 'False'] : (question.options || ['', '', '', ''])).map((opt, optIdx) => {
        if (qType === 'multiple-choice' && optIdx >= 4) return '';
        const textVal = typeof opt === 'object' ? (opt.prompt || '') : (opt || '');
        return `
                            <div style="display: flex; gap: 10px; margin-bottom: 8px; align-items: center;">
                                <input type="radio" name="correct-${question.id}" value="${optIdx}" ${question.correctAnswer === optIdx ? 'checked' : ''} onchange="updateQuestion(${topicId}, ${quizId}, ${question.id}, 'correctAnswer', ${optIdx})" style="width: auto; cursor: pointer;">
                                <input type="text" class="form-control" placeholder="${qType === 'true-false' ? textVal : 'Option ' + (optIdx + 1)}" value="${String(textVal).replace(/"/g, '&quot;')}" ${qType === 'true-false' ? 'readonly' : ''} onchange="updateQuestionOption(${topicId}, ${quizId}, ${question.id}, ${optIdx}, this.value)" style="${qType === 'true-false' ? 'background: #f5f5f5; cursor: not-allowed;' : ''}">
                            </div>
                        `;
    }).join('')}
                </div>
            ` : qType === 'matching' ? `
                <div class="form-group">
                    <label>Matching Pairs (Prompt → Correct Match)</label>
                    ${matchingPairs.map((rawPair, pIdx) => {
                        let pair = rawPair;
                        if (typeof rawPair === 'string') {
                            try { pair = JSON.parse(rawPair); } catch (_) { pair = { prompt: rawPair, match: '' }; }
                        }
                        pair = pair || {};
                        return `
                        <div class="row g-2 mb-1">
                            <div class="col-6"><input type="text" class="form-control form-control-sm" placeholder="Prompt ${pIdx + 1}" value="${String(pair.prompt || pair.left || '').replace(/"/g, '&quot;')}" onchange="updateMatchingPair(${topicId}, ${quizId}, ${question.id}, ${pIdx}, 'prompt', this.value)"></div>
                            <div class="col-6"><input type="text" class="form-control form-control-sm" placeholder="Match ${pIdx + 1}" value="${String(pair.match || pair.right || '').replace(/"/g, '&quot;')}" onchange="updateMatchingPair(${topicId}, ${quizId}, ${question.id}, ${pIdx}, 'match', this.value)"></div>
                        </div>
                    `;
                    }).join('')}
                </div>
            ` : qType === 'short-answer' ? `
                <div class="form-group">
                    <label>Expected Exact / Keyword Answer</label>
                    <input type="text" class="form-control form-control-sm" placeholder="e.g. Kubernetes" value="${(question.correctAnswerText || '').replace(/"/g, '&quot;')}" onchange="updateQuestion(${topicId}, ${quizId}, ${question.id}, 'correctAnswerText', this.value)">
                </div>
            ` : `
                <div class="small text-muted mb-2">Open-ended essay prompt reviewed with rubric / instructor grading.</div>
            `}
            <div class="form-group mb-0">
                <label class="small">Feedback / Explanation (shown after grading)</label>
                <input type="text" class="form-control form-control-sm" placeholder="Optional explanation..." value="${(question.explanation || '').replace(/"/g, '&quot;')}" onchange="updateQuestion(${topicId}, ${quizId}, ${question.id}, 'explanation', this.value)">
            </div>
        </div>
    `;
}

function deleteQuestion(topicId, quizId, questionId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const quiz = topic.quizzes.find(q => q.id === quizId);
    if (!quiz || !quiz.questions) return;

    quiz.questions = quiz.questions.filter(q => q.id !== questionId);
    quiz.expanded = true;
    renderTopicContent(topicId);
}

function updateQuestion(topicId, quizId, questionId, field, value) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const quiz = topic.quizzes.find(q => q.id === quizId);
    if (!quiz || !quiz.questions) return;

    const question = quiz.questions.find(q => q.id === questionId);
    if (question) {
        question[field] = value;
    }
}

function updateQuestionType(topicId, quizId, questionId, type) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const quiz = topic.quizzes.find(q => q.id === quizId);
    if (!quiz || !quiz.questions) return;

    const question = quiz.questions.find(q => q.id === questionId);
    if (question) {
        question.type = type;
        if (type === 'true-false') {
            question.options = ['True', 'False'];
            question.correctAnswer = 0;
        } else if (type === 'matching') {
            question.options = [{ prompt: '', match: '' }, { prompt: '', match: '' }, { prompt: '', match: '' }];
        } else if (type === 'short-answer' || type === 'essay') {
            question.options = [];
        } else if (type === 'multiple-choice') {
            if (!question.options || question.options.length < 4 || typeof question.options[0] === 'object') {
                question.options = ['', '', '', ''];
            }
            if (question.correctAnswer >= question.options.length) {
                question.correctAnswer = 0;
            }
        }
        quiz.expanded = true;
        renderTopicContent(topicId);
    }
}

function updateQuestionOption(topicId, quizId, questionId, optionIndex, value) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const quiz = topic.quizzes.find(q => q.id === quizId);
    if (!quiz || !quiz.questions) return;

    const question = quiz.questions.find(q => q.id === questionId);
    if (question && question.options) {
        question.options[optionIndex] = value;
    }
}

// Video Upload Function
async function handleVideoUpload(topicId, itemId, files) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const lesson = topic.lessons.find(l => l.id === itemId);
    if (!lesson || !files || files.length === 0) return;

    const videoFile = files[0];

    const validVideoTypes = ['video/mp4', 'video/avi', 'video/quicktime', 'video/webm', 'video/x-msvideo', 'video/x-matroska'];
    if (!validVideoTypes.includes(videoFile.type) && !videoFile.name.match(/\.(mp4|avi|mov|webm|mkv)$/i)) {
        alert('Please upload a valid video file (MP4, AVI, MOV, WEBM, MKV)');
        return;
    }

    const maxSize = 512 * 1024 * 1024;
    if (videoFile.size > maxSize) {
        alert('Video file size must be less than 512MB');
        return;
    }

    const uploadEndpoint = window.courseBuilderRoutes?.uploadLessonVideo;
    if (!uploadEndpoint) {
        lesson.videoFile = { name: videoFile.name, size: videoFile.size, file: videoFile };
        lesson.expanded = true;
        renderTopicContent(topicId);
        return;
    }

    lesson.videoType = 'rustfs';
    lesson.videoFile = null;
    lesson.videoUpload = { status: 'uploading', name: videoFile.name, percent: 0 };
    lesson.expanded = true;
    renderTopicContent(topicId);

    const chunkSize = 8 * 1024 * 1024; // 8 MB chunks stay well under Cloudflare's 100 MB request cap
    const csrfToken = window.courseBuilderRoutes?.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const sendFormWithProgress = (formData, onProgress) => new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', uploadEndpoint, true);
        xhr.setRequestHeader('Accept', 'application/json');
        if (csrfToken) xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        xhr.upload.onprogress = (evt) => {
            if (evt.lengthComputable && typeof onProgress === 'function') {
                onProgress(evt.loaded, evt.total);
            }
        };
        xhr.onload = () => {
            let data = {};
            try { data = xhr.responseText ? JSON.parse(xhr.responseText) : {}; } catch (e) {}
            if (xhr.status >= 200 && xhr.status < 300 && data.success) {
                resolve(data);
            } else {
                reject(new Error(data.message || `HTTP ${xhr.status}`));
            }
        };
        xhr.onerror = () => reject(new Error('Network error during upload'));
        xhr.send(formData);
    });

    const updateUploadProgress = (pct) => {
        lesson.videoUpload.percent = pct;
        const pctEl = document.getElementById(`video-upload-pct-${itemId}`);
        const barEl = document.getElementById(`video-upload-bar-${itemId}`);
        if (pctEl) pctEl.textContent = String(pct);
        if (barEl) barEl.style.width = `${pct}%`;
    };

    try {
        let finalResult = null;
        if (videoFile.size <= chunkSize) {
            const fd = new FormData();
            fd.append('video', videoFile);
            fd.append('file_name', videoFile.name);
            if (lesson.id) fd.append('lesson_id', lesson.id);
            finalResult = await sendFormWithProgress(fd, (loaded, total) => {
                updateUploadProgress(Math.min(99, Math.round((loaded / total) * 100)));
            });
        } else {
            const totalChunks = Math.ceil(videoFile.size / chunkSize);
            const uploadId = `vid_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
            for (let idx = 0; idx < totalChunks; idx++) {
                const start = idx * chunkSize;
                const end = Math.min(videoFile.size, start + chunkSize);
                const slice = videoFile.slice(start, end);
                const fd = new FormData();
                fd.append('chunk', slice, videoFile.name);
                fd.append('upload_id', uploadId);
                fd.append('chunk_index', String(idx));
                fd.append('total_chunks', String(totalChunks));
                fd.append('file_name', videoFile.name);
                if (lesson.id) fd.append('lesson_id', lesson.id);
                finalResult = await sendFormWithProgress(fd, (loaded, total) => {
                    const overall = ((idx + (loaded / total)) / totalChunks) * 100;
                    updateUploadProgress(Math.min(99, Math.round(overall)));
                });
            }
        }

        lesson.videoPath = finalResult.path;
        lesson.storageDisk = finalResult.disk || 'rustfs_media';
        lesson.hlsStatus = finalResult.hls_status || 'pending';
        lesson.uploadedFileName = finalResult.file_name || videoFile.name;
        lesson.videoUpload = { status: 'done', name: videoFile.name, percent: 100 };
        lesson.videoFile = null;
        renderTopicContent(topicId);
    } catch (err) {
        lesson.videoUpload = { status: 'error', name: videoFile.name, percent: 0, error: err.message || 'Upload failed' };
        lesson.videoFile = { name: videoFile.name, size: videoFile.size, file: videoFile };
        renderTopicContent(topicId);
    }
}

// Assignment File Functions
function handleAssignmentFiles(topicId, itemId, files) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const assignment = topic.assignments.find(a => a.id === itemId);
    if (!assignment || !files || files.length === 0) return;

    if (!assignment.attachments) assignment.attachments = [];

    Array.from(files).forEach(file => {
        const maxSize = 10 * 1024 * 1024;
        if (file.size > maxSize) {
            alert(`${file.name} exceeds the 10MB limit`);
            return;
        }

        assignment.attachments.push({
            id: Math.floor(Date.now() * 10 + Math.random() * 10),
            name: file.name,
            size: file.size,
            file: file
        });
    });

    assignment.expanded = true;
    renderTopicContent(topicId);
}

function removeAssignmentFile(topicId, itemId, fileIndex) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const assignment = topic.assignments.find(a => a.id === itemId);
    if (!assignment || !assignment.attachments) return;

    assignment.attachments.splice(fileIndex, 1);
    assignment.expanded = true;
    renderTopicContent(topicId);
}

function handleLessonAttachments(topicId, itemId, files) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;
    const lesson = topic.lessons.find(l => l.id === itemId);
    if (!lesson || !files || files.length === 0) return;
    if (!Array.isArray(lesson.attachments)) lesson.attachments = [];

    Array.from(files).forEach(file => {
        if (file.size > 25 * 1024 * 1024) {
            alert(`${file.name} exceeds the 25MB attachment limit.`);
            return;
        }
        lesson.attachments.push({ id: null, name: file.name, size: file.size, file: file });
    });

    lesson.expanded = true;
    renderTopicContent(topicId);
}

function removeLessonAttachment(topicId, itemId, fileIndex) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;
    const lesson = topic.lessons.find(l => l.id === itemId);
    if (!lesson || !Array.isArray(lesson.attachments)) return;
    lesson.attachments.splice(fileIndex, 1);
    lesson.expanded = true;
    renderTopicContent(topicId);
}

async function loadQuestionBanksIntoQuiz(topicId, quizId, targetDivId) {
    const box = document.getElementById(targetDivId);
    if (!box || !window.courseBuilderRoutes?.questionBanksList) return;
    box.innerHTML = '<div style="font-size:12px;color:#013BA6;">Loading question banks...</div>';
    try {
        const res = await fetch(window.courseBuilderRoutes.questionBanksList, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const banks = Array.isArray(data.banks) ? data.banks : [];
        if (banks.length === 0) {
            box.innerHTML = '<div style="font-size:12px;color:#64748b;">No question banks found yet.</div>';
            return;
        }
        const opts = banks.map(b => `<option value="${b.id}">${b.title} (${b.items_count || 0} Qs)</option>`).join('');
        box.innerHTML = `<select class="form-control form-control-sm" onchange="updateContentItem(${topicId}, ${quizId}, 'quiz', 'questionBankId', this.value); renderTopicContent(${topicId});"><option value="">-- Select Question Bank --</option>${opts}</select>`;
    } catch (e) {
        box.innerHTML = '<div style="font-size:12px;color:#dc2626;">Could not load question banks.</div>';
    }
}

function initialiseTopicItemsFromChildren(topic) {
    if (!topic) {
        return;
    }

    if (!Array.isArray(topic.items) || topic.items.length === 0) {
        topic.items = [];

        const lessonList = (topic.lessons || []).slice().sort(sortByOrderOrIndex);
        const quizList = (topic.quizzes || []).slice().sort(sortByOrderOrIndex);
        const assignmentList = (topic.assignments || []).slice().sort(sortByOrderOrIndex);

        lessonList.forEach((lesson) => {
            topic.items.push({ id: lesson.id, type: 'lesson' });
        });
        quizList.forEach((quiz) => {
            topic.items.push({ id: quiz.id, type: 'quiz' });
        });
        assignmentList.forEach((assignment) => {
            topic.items.push({ id: assignment.id, type: 'assignment' });
        });
    }

    syncTopicCollections(topic);
}

function ensureTopicItems(topic) {
    if (!topic) return;

    if (!Array.isArray(topic.items)) {
        topic.items = [];
    }

    const appendIfMissing = (id, type) => {
        if (!topic.items.find(ref => ref.id === id && ref.type === type)) {
            topic.items.push({ id, type });
        }
    };

    (topic.lessons || []).forEach(lesson => appendIfMissing(lesson.id, 'lesson'));
    (topic.quizzes || []).forEach(quiz => appendIfMissing(quiz.id, 'quiz'));
    (topic.assignments || []).forEach(assignment => appendIfMissing(assignment.id, 'assignment'));

    topic.items = topic.items.filter(ref => {
        return Boolean(findTopicItemByReference(topic, ref));
    });

    syncTopicCollections(topic);
}

function findTopicItemByReference(topic, reference) {
    if (!reference || !topic) return null;

    if (reference.type === 'lesson') {
        const found = topic.lessons.find(item => item.id === reference.id);
        if (found) {
            found.type = 'lesson';
        }
        return found || null;
    }

    if (reference.type === 'quiz') {
        const found = topic.quizzes.find(item => item.id === reference.id);
        if (found) {
            found.type = 'quiz';
        }
        return found || null;
    }

    if (reference.type === 'assignment') {
        const found = topic.assignments.find(item => item.id === reference.id);
        if (found) {
            found.type = 'assignment';
        }
        return found || null;
    }

    return null;
}

function sortByOrderOrIndex(a, b) {
    const orderA = typeof a.order !== 'undefined' ? a.order : 0;
    const orderB = typeof b.order !== 'undefined' ? b.order : 0;
    if (orderA === orderB) {
        return 0;
    }
    return orderA < orderB ? -1 : 1;
}

function initialiseTopicSortable() {
    const container = document.getElementById('curriculumContainer');
    if (!container || typeof Sortable === 'undefined') {
        return;
    }

    if (topicSortableInstance) {
        topicSortableInstance.destroy();
    }

    topicSortableInstance = Sortable.create(container, {
        handle: '.topic-drag-handle',
        animation: 200,
        onEnd: function (evt) {
            if (evt.oldIndex === evt.newIndex) {
                return;
            }
            const movedTopic = topics.splice(evt.oldIndex, 1)[0];
            topics.splice(evt.newIndex, 0, movedTopic);
            renderTopics();
        }
    });
}

function initialiseContentSortable(topicId) {
    if (typeof Sortable === 'undefined') {
        return;
    }

    const container = document.querySelector(`.topic-content-list[data-content-list="${topicId}"]`);
    if (!container) {
        return;
    }

    if (contentSortableInstances[topicId]) {
        const existing = contentSortableInstances[topicId];
        if (existing && typeof existing.destroy === 'function') {
            existing.destroy();
        }
    }

    contentSortableInstances[topicId] = Sortable.create(container, {
        handle: '.content-item-header .fa-grip-vertical',
        animation: 200,
        onEnd: function (evt) {
            if (evt.oldIndex === evt.newIndex) {
                return;
            }

            const topic = topics.find(t => t.id === topicId);
            if (!topic || !Array.isArray(topic.items)) {
                return;
            }

            const movedItem = topic.items.splice(evt.oldIndex, 1)[0];
            topic.items.splice(evt.newIndex, 0, movedItem);
            syncTopicCollections(topic);
        }
    });
}

function syncTopicCollections(topic) {
    if (!topic) return;

    const lessonMap = new Map((topic.lessons || []).map(item => [item.id, item]));
    const quizMap = new Map((topic.quizzes || []).map(item => [item.id, item]));
    const assignmentMap = new Map((topic.assignments || []).map(item => [item.id, item]));

    const newLessons = [];
    const newQuizzes = [];
    const newAssignments = [];

    (topic.items || []).forEach(ref => {
        if (ref.type === 'lesson' && lessonMap.has(ref.id)) {
            const lesson = lessonMap.get(ref.id);
            lesson.order = newLessons.length;
            newLessons.push(lesson);
            lessonMap.delete(ref.id);
        } else if (ref.type === 'quiz' && quizMap.has(ref.id)) {
            const quiz = quizMap.get(ref.id);
            quiz.order = newQuizzes.length;
            newQuizzes.push(quiz);
            quizMap.delete(ref.id);
        } else if (ref.type === 'assignment' && assignmentMap.has(ref.id)) {
            const assignment = assignmentMap.get(ref.id);
            assignment.order = newAssignments.length;
            newAssignments.push(assignment);
            assignmentMap.delete(ref.id);
        }
    });

    lessonMap.forEach(value => {
        value.order = newLessons.length;
        newLessons.push(value);
    });
    quizMap.forEach(value => {
        value.order = newQuizzes.length;
        newQuizzes.push(value);
    });
    assignmentMap.forEach(value => {
        value.order = newAssignments.length;
        newAssignments.push(value);
    });

    topic.lessons = newLessons;
    topic.quizzes = newQuizzes;
    topic.assignments = newAssignments;
}

async function loadMoodleCoursesForLesson(topicId, itemId) {
    const picker = document.getElementById(`moodle-picker-${itemId}`);
    if (!picker || !window.courseBuilderRoutes?.moodleCourses) return;

    picker.innerHTML = '<div style="font-size:12px;color:#013BA6;"><i class="fa-solid fa-spinner fa-spin"></i> Loading Interactive Library...</div>';
    try {
        const res = await fetch(window.courseBuilderRoutes.moodleCourses, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!data.success || !Array.isArray(data.courses) || data.courses.length === 0) {
            picker.innerHTML = `<div style="font-size:12px;color:#b45309;">${data.message || 'No interactive containers returned. You can enter Module Container / Activity ID manually below.'}</div>`;
            return;
        }
        const options = data.courses.map(c => `<option value="${c.id}">${c.fullname} (${c.shortname})</option>`).join('');
        picker.innerHTML = `
            <select class="form-control form-control-sm" onchange="loadMoodleActivitiesForLesson(${topicId}, ${itemId}, this.value)">
                <option value="">-- Select Curriculum Container --</option>
                ${options}
            </select>
            <div id="moodle-activities-${itemId}" style="margin-top:8px;"></div>
        `;
    } catch (e) {
        picker.innerHTML = '<div style="font-size:12px;color:#dc2626;">Failed to load interactive library.</div>';
    }
}

async function loadMoodleActivitiesForLesson(topicId, itemId, moodleCourseId) {
    if (!moodleCourseId) return;
    updateContentItem(topicId, itemId, 'lesson', 'moodleCourseId', moodleCourseId);

    const container = document.getElementById(`moodle-activities-${itemId}`);
    if (!container || !window.courseBuilderRoutes?.moodleContentsBase) return;

    container.innerHTML = '<div style="font-size:12px;color:#013BA6;"><i class="fa-solid fa-spinner fa-spin"></i> Fetching H5P/SCORM/Interactive activities...</div>';
    try {
        const res = await fetch(`${window.courseBuilderRoutes.moodleContentsBase}/${moodleCourseId}/contents`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const activities = Array.isArray(data.activities) ? data.activities : [];
        if (activities.length === 0) {
            container.innerHTML = '<div style="font-size:12px;color:#64748b;">No sub-modules found. Container launch ID is linked.</div>';
            return;
        }
        window._moodleActivityCache = window._moodleActivityCache || {};
        activities.forEach(a => { window._moodleActivityCache[a.cmid] = a; });

        const opts = activities.map(a => `<option value="${a.cmid}">[${a.modname.toUpperCase()}] ${a.section}: ${a.name}</option>`).join('');
        container.innerHTML = `
            <select class="form-control form-control-sm" onchange="selectMoodleActivityForLesson(${topicId}, ${itemId}, ${moodleCourseId}, this.value)">
                <option value="">-- Optional: Select Specific Interactive Activity / Lab --</option>
                ${opts}
            </select>
        `;
    } catch (e) {
        container.innerHTML = '<div style="font-size:12px;color:#dc2626;">Could not load interactive activities.</div>';
    }
}

function selectMoodleActivityForLesson(topicId, itemId, moodleCourseId, cmid) {
    updateContentItem(topicId, itemId, 'lesson', 'moodleCourseId', moodleCourseId);
    updateContentItem(topicId, itemId, 'lesson', 'moodleCmid', cmid || '');
    const cached = window._moodleActivityCache?.[cmid];
    if (cached && cached.url) {
        updateContentItem(topicId, itemId, 'lesson', 'moodleLaunchUrl', cached.url);
    }
    renderTopicContent(topicId);
}

async function retranscodeBuilderLesson(lessonId) {
    if (!lessonId || !window.courseBuilderRoutes?.lessonsBase) return;
    const statusEl = document.getElementById(`builder-hls-status-${lessonId}`);
    if (statusEl) statusEl.textContent = 'pending...';
    try {
        const res = await fetch(`${window.courseBuilderRoutes.lessonsBase}/${lessonId}/retranscode`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf,
                'Accept': 'application/json'
            }
        });
        const data = await res.json();
        if (statusEl) {
            statusEl.textContent = data.hls_status || (data.success ? 'pending' : 'error');
        }
    } catch (e) {
        if (statusEl) statusEl.textContent = 'error';
    }
}

function updateMatchingPair(topicId, quizId, questionId, pairIdx, side, value) {
    const topic = topics.find(t => t.id === topicId);
    const quiz = topic?.quizzes?.find(q => q.id === quizId);
    const question = quiz?.questions?.find(q => q.id === questionId);
    if (!question) return;
    if (!Array.isArray(question.options)) question.options = [];
    if (!question.options[pairIdx] || typeof question.options[pairIdx] !== 'object') {
        question.options[pairIdx] = { prompt: '', match: '' };
    }
    question.options[pairIdx][side] = value;
}

function addRubricRow(topicId, assignmentId) {
    const topic = topics.find(t => t.id === topicId);
    const item = topic?.assignments?.find(a => a.id === assignmentId);
    if (!item) return;
    if (!Array.isArray(item.rubric)) item.rubric = [];
    item.rubric.push({ criterion: '', points: 25, description: '' });
    item.expanded = true;
    renderTopicContent(topicId);
}

function updateRubricRow(topicId, assignmentId, rowIdx, field, value) {
    const topic = topics.find(t => t.id === topicId);
    const item = topic?.assignments?.find(a => a.id === assignmentId);
    if (!item || !Array.isArray(item.rubric) || !item.rubric[rowIdx]) return;
    item.rubric[rowIdx][field] = field === 'points' ? (parseInt(value, 10) || 0) : value;
}

function removeRubricRow(topicId, assignmentId, rowIdx) {
    const topic = topics.find(t => t.id === topicId);
    const item = topic?.assignments?.find(a => a.id === assignmentId);
    if (!item || !Array.isArray(item.rubric)) return;
    item.rubric.splice(rowIdx, 1);
    item.expanded = true;
    renderTopicContent(topicId);
}

function openRichLessonModal(topicId, itemId) {
    const topic = topics.find(t => t.id === topicId);
    const item = topic?.lessons?.find(l => l.id === itemId);
    if (!item) return;
    document.getElementById('richLessonTopicId').value = topicId;
    document.getElementById('richLessonItemId').value = itemId;
    document.getElementById('richLessonTitleInput').value = item.title || '';
    document.getElementById('richLessonHtmlEditor').innerHTML = item.contentText || item.description || '<p>Author your lesson notes, HTML tables, media, or code examples here...</p>';
    openBuilderModal('richLessonModal');
}

async function draftRichLessonWithAi() {
    const title = document.getElementById('richLessonTitleInput')?.value.trim() || 'Lesson Content';
    const editor = document.getElementById('richLessonHtmlEditor');
    if (!editor || !window.courseBuilderRoutes?.aiStudio) return;
    const prev = editor.innerHTML;
    editor.innerHTML = '<div class="text-muted small"><i class="fa-solid fa-spinner fa-spin me-1"></i>Drafting rich lesson content with Wolinet AI...</div>';
    try {
        const res = await fetch(window.courseBuilderRoutes.aiStudio, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf },
            body: JSON.stringify({ mode: 'lesson_text', prompt: title, course_title: document.getElementById('course-title')?.value || '' })
        });
        const data = await res.json();
        if (data.success && data.data?.content_text) {
            editor.innerHTML = data.data.content_text;
        } else {
            editor.innerHTML = prev;
        }
    } catch (e) {
        editor.innerHTML = prev;
    }
}

function saveRichLessonModal() {
    const topicId = parseFloat(document.getElementById('richLessonTopicId').value);
    const itemId = parseFloat(document.getElementById('richLessonItemId').value);
    const topic = topics.find(t => t.id === topicId);
    const item = topic?.lessons?.find(l => l.id === itemId);
    if (!item) return;
    item.title = document.getElementById('richLessonTitleInput').value.trim() || item.title;
    item.contentText = document.getElementById('richLessonHtmlEditor').innerHTML;
    if (!item.videoType || item.videoType === 'url') {
        item.videoType = 'rich_page';
        item.lessonType = 'rich_page';
    }
    renderTopicContent(topicId);
    closeBuilderModal('richLessonModal');
}

function openInteractiveActivityModal(topicId, itemId) {
    const topic = topics.find(t => t.id === topicId);
    const item = topic?.lessons?.find(l => l.id === itemId);
    if (!item) return;
    document.getElementById('interTopicId').value = topicId;
    document.getElementById('interItemId').value = itemId;
    document.getElementById('interTitleInput').value = item.title || '';
    const cfg = item.interactiveConfig || {};
    const fmt = cfg.activity_type || (['forum', 'table', 'board', 'checklist'].includes(item.lessonType) ? item.lessonType : 'flashcards');
    document.getElementById('interActivityType').value = fmt;
    window._activeInteractiveConfig = JSON.parse(JSON.stringify(cfg));
    renderInteractiveBuilderFields();
    openBuilderModal('interactiveActivityModal');
}

function renderInteractiveBuilderFields() {
    const fmt = document.getElementById('interActivityType')?.value || 'flashcards';
    const box = document.getElementById('interBuilderFields');
    const cfg = window._activeInteractiveConfig || {};
    if (!box) return;

    if (fmt === 'flashcards' || fmt === 'drag_drop') {
        const cards = Array.isArray(cfg.cards) && cfg.cards.length ? cfg.cards : [{ front: 'Term / Concept', back: 'Definition / Answer' }];
        window._activeInteractiveConfig = Object.assign({}, cfg, { activity_type: fmt, cards });
        box.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small font-weight-bold">${fmt === 'flashcards' ? 'Flashcard Pairs (Front → Back)' : 'Drag &amp; Drop Pairs (Item → Target Zone)'}</span>
                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="window._activeInteractiveConfig.cards.push({front:'',back:''});renderInteractiveBuilderFields();">+ Add Card</button>
            </div>
            ${cards.map((c, idx) => `
                <div class="row g-2 mb-1">
                    <div class="col-5"><input type="text" class="form-control form-control-sm" value="${(c.front || '').replace(/"/g, '&quot;')}" onchange="window._activeInteractiveConfig.cards[${idx}].front=this.value" placeholder="Front / Prompt"></div>
                    <div class="col-6"><input type="text" class="form-control form-control-sm" value="${(c.back || '').replace(/"/g, '&quot;')}" onchange="window._activeInteractiveConfig.cards[${idx}].back=this.value" placeholder="Back / Match"></div>
                    <div class="col-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="window._activeInteractiveConfig.cards.splice(${idx},1);renderInteractiveBuilderFields();">&times;</button></div>
                </div>
            `).join('')}
        `;
    } else if (fmt === 'checklist') {
        const items = Array.isArray(cfg.items) && cfg.items.length ? cfg.items : ['Read overview notes', 'Complete practical exercise'];
        window._activeInteractiveConfig = Object.assign({}, cfg, { activity_type: fmt, items });
        box.innerHTML = `
            <label class="small font-weight-bold mb-1">Checklist Tasks (one per line)</label>
            <textarea id="interChecklistLines" class="form-control form-control-sm" rows="5" onchange="window._activeInteractiveConfig.items=this.value.split('\\n').map(s=>s.trim()).filter(Boolean)">${items.join('\n')}</textarea>
        `;
    } else if (fmt === 'table') {
        const cols = Array.isArray(cfg.columns) && cfg.columns.length ? cfg.columns : ['Criterion', 'Observation', 'Status'];
        const rows = Array.isArray(cfg.rows) && cfg.rows.length ? cfg.rows : [['Sample Row', 'Initial data', 'Verified']];
        window._activeInteractiveConfig = Object.assign({}, cfg, { activity_type: fmt, columns: cols, rows });
        box.innerHTML = `
            <div class="mb-2">
                <label class="small font-weight-bold mb-1">Columns (comma-separated)</label>
                <input type="text" class="form-control form-control-sm" value="${cols.join(', ')}" onchange="window._activeInteractiveConfig.columns=this.value.split(',').map(s=>s.trim()).filter(Boolean)">
            </div>
            <div>
                <label class="small font-weight-bold mb-1">Starter Rows (comma-separated per line)</label>
                <textarea class="form-control form-control-sm" rows="4" onchange="window._activeInteractiveConfig.rows=this.value.split('\\n').filter(Boolean).map(r=>r.split(',').map(c=>c.trim()))">${rows.map(r => r.join(', ')).join('\n')}</textarea>
            </div>
        `;
    } else {
        const promptVal = cfg.prompt || cfg.description || '';
        window._activeInteractiveConfig = Object.assign({}, cfg, { activity_type: fmt, prompt: promptVal });
        box.innerHTML = `
            <label class="small font-weight-bold mb-1">Scenario / Checkpoint / Discussion Prompt</label>
            <textarea class="form-control form-control-sm" rows="4" onchange="window._activeInteractiveConfig.prompt=this.value" placeholder="Describe the interactive prompt, checkpoints, or board instructions...">${promptVal}</textarea>
        `;
    }
}

function saveInteractiveActivityModal() {
    const topicId = parseFloat(document.getElementById('interTopicId').value);
    const itemId = parseFloat(document.getElementById('interItemId').value);
    const topic = topics.find(t => t.id === topicId);
    const item = topic?.lessons?.find(l => l.id === itemId);
    if (!item) return;
    const fmt = document.getElementById('interActivityType').value;
    item.title = document.getElementById('interTitleInput').value.trim() || item.title;
    item.interactiveConfig = Object.assign({}, window._activeInteractiveConfig || {}, { activity_type: fmt });
    if (['forum', 'table', 'board', 'checklist'].includes(fmt)) {
        item.lessonType = fmt;
        item.videoType = fmt;
    } else {
        item.lessonType = 'interactive';
        item.videoType = 'interactive';
    }
    renderTopicContent(topicId);
    closeBuilderModal('interactiveActivityModal');
}

function openRulesModal(scope, topicId, itemId = null, itemType = null) {
    document.getElementById('ruleTargetScope').value = scope;
    document.getElementById('ruleTopicId').value = topicId;
    document.getElementById('ruleItemId').value = itemId || '';
    document.getElementById('ruleItemType').value = itemType || '';

    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const compSelect = document.getElementById('ruleCompletionSelect');
    const condBlock = document.getElementById('ruleConditionalBlock');
    const xpInput = document.getElementById('ruleXpPoints');

    if (scope === 'topic') {
        condBlock.style.display = 'block';
        compSelect.innerHTML = `
            <option value="all_items" ${topic.completionRule === 'all_items' ? 'selected' : ''}>Require all activities in module</option>
            <option value="any_item" ${topic.completionRule === 'any_item' ? 'selected' : ''}>Complete any activity in module</option>
            <option value="manual" ${topic.completionRule === 'manual' ? 'selected' : ''}>Manual instructor sign-off</option>
        `;
        document.getElementById('ruleUnlockType').value = topic.unlockRule?.type || '';
        document.getElementById('ruleUnlockMinScore').value = topic.unlockRule?.min_score ?? 70;
        xpInput.value = topic.xpPoints ?? 20;
    } else {
        condBlock.style.display = 'none';
        const item = itemType === 'quiz'
            ? topic.quizzes?.find(q => q.id === itemId)
            : itemType === 'assignment'
                ? topic.assignments?.find(a => a.id === itemId)
                : topic.lessons?.find(l => l.id === itemId);
        if (!item) return;
        const curr = item.completionRule || (itemType === 'quiz' ? 'pass_grade' : itemType === 'assignment' ? 'submit' : 'manual');
        if (itemType === 'quiz') {
            compSelect.innerHTML = `
                <option value="pass_grade" ${curr === 'pass_grade' ? 'selected' : ''}>Minimum quiz pass score required</option>
                <option value="attempt" ${curr === 'attempt' ? 'selected' : ''}>Any completed attempt</option>
                <option value="manual" ${curr === 'manual' ? 'selected' : ''}>Manual instructor sign-off</option>
            `;
        } else if (itemType === 'assignment') {
            compSelect.innerHTML = `
                <option value="submit" ${curr === 'submit' ? 'selected' : ''}>Submission required</option>
                <option value="graded" ${curr === 'graded' ? 'selected' : ''}>Instructor graded required</option>
                <option value="manual" ${curr === 'manual' ? 'selected' : ''}>Manual instructor sign-off</option>
            `;
        } else {
            compSelect.innerHTML = `
                <option value="manual" ${curr === 'manual' ? 'selected' : ''}>Student manual checkbox</option>
                <option value="view" ${curr === 'view' ? 'selected' : ''}>Automatic on view / watch</option>
                <option value="min_score" ${curr === 'min_score' ? 'selected' : ''}>Minimum activity score required</option>
                <option value="submit" ${curr === 'submit' ? 'selected' : ''}>Submission required</option>
            `;
        }
        xpInput.value = item.xpPoints ?? (itemType === 'quiz' ? 25 : itemType === 'assignment' ? 30 : 10);
    }
    openBuilderModal('rulesCompletionModal');
}

function saveRulesCompletionModal() {
    const scope = document.getElementById('ruleTargetScope').value;
    const topicId = parseFloat(document.getElementById('ruleTopicId').value);
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const compRule = document.getElementById('ruleCompletionSelect').value;
    const xpVal = parseInt(document.getElementById('ruleXpPoints').value || '0', 10) || 0;

    if (scope === 'topic') {
        topic.completionRule = compRule;
        topic.xpPoints = xpVal;
        const unlockType = document.getElementById('ruleUnlockType').value;
        const minScore = parseInt(document.getElementById('ruleUnlockMinScore').value || '70', 10) || 0;
        topic.unlockRule = unlockType ? { type: unlockType, min_score: minScore } : null;
        renderTopics();
    } else {
        const itemId = parseFloat(document.getElementById('ruleItemId').value);
        const itemType = document.getElementById('ruleItemType').value;
        const item = itemType === 'quiz'
            ? topic.quizzes?.find(q => q.id === itemId)
            : itemType === 'assignment'
                ? topic.assignments?.find(a => a.id === itemId)
                : topic.lessons?.find(l => l.id === itemId);
        if (item) {
            item.completionRule = compRule;
            item.xpPoints = xpVal;
            renderTopicContent(topicId);
        }
    }
    closeBuilderModal('rulesCompletionModal');
}