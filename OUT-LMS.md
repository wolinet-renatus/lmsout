1. Admin-Curated Modular Pay-Per-Topic Curriculum: MICRO \-learning with Wolinet AI course generation (aiCourseBuilder, aiStudio, generateDescription),video ), co-instructor assignment, drip scheduling, and flexible pricing — supporting free courses, paid full courses, and individual per-topic (module) pricing (course\_topics.is\_free, course\_topics.price).

### Modular Pay-Per-Topic Pricing, Checkout & Payment Gateways

| Ref | Requirement Description |
| ----- | ----- |
| R5.1 | The system shall allow each course topic (course\_topics) to be configured as is\_free \= true or individually priced (price \> 0), enabling Scholars to enroll in free modules immediately and purchase individual paid topics (payments.course\_topic\_id, enrollments.course\_topic\_id) or upgrade to the full course at any time. |
| R5.2 | The checkout interface (/courses/{id}/checkout, /bundles/{id}/checkout) shall render exclusively active/enabled payment gateways (payment\_gateway\_settings.is\_enabled \= true); any gateway disabled in Admin shall be completely hidden from checkout selection and rejected server-side if submitted. |
| R5.3 | The system shall support Pesapal v3 Express Iframe checkout (/payment/pesapal/callback, /payment/pesapal/ipn, /payment/pesapal/status) for Tanzanian mobile money (M-Pesa, Mixx by Yas / Tigo Pesa, Airtel Money, HaloPesa) and cards, verifying transaction status server-side before activating enrollment. |
| R5.4 | The system shall support Stripe, Flutterwave, and PayPal online checkout callbacks (/payment/{provider}/callback) whenever enabled and configured with credentials in Admin. |
| R5.5 | The system shall support Offline Lipa Namba / TANQR checkout seeded with Lipa Namba 61237100 (KOMANYA LUCAS NGONZELA / TIPS · Selcom Pay TANQR), automatically rendering the scannable QR image and downloadable PDF (61237100\_QR-2.pdf / .png) at checkout, capturing the scholar's transaction reference and receipt upload, and queuing the payment for Admin approval. |
| R5.6 | Upon payment completion (automatic online callback/IPN or Admin approval of offline receipt), the system shall atomically activate the corresponding full-course, topic-specific, or bundle enrollment, apply coupon usage tracking (coupon\_usages), compute tax, and credit instructor revenue shares (RevenueShareService). |

###  Multimedia Learning Player, Video Streaming & Drip Scheduling

| Ref | Requirement Description |
| ----- | ----- |
| R6.1 | The system shall provide a responsive Scholar learning player (/student/courses/{courseId}/access) organizing curriculum hierarchically by CourseTopic and Lesson with live sidebar refresh (/sidebar/refresh), content search (/search), and lesson loading (/lesson/load). |
| R6.2 | The system shall support diverse multimedia lesson types (lesson\_type): uploaded local video (streamed with HTTP Byte-Range seeking via /api/video/stream), external YouTube/Vimeo video URLs, rich HTML reading notes (content\_text), and downloadable/inline PDF, document, or slide attachments (attachment\_path, attachment\_name, attachment\_type). |
| R6.3 | The system shall enforce access gates on every lesson load: free topics (topic.is\_free), free/preview lessons (lesson.is\_free / lesson.is\_preview), full-course enrollments, and matching topic-specific enrollments shall grant access; locked paid topics shall render an interactive locked-content view displaying topic price and direct checkout buttons for unlocking the topic or full course. |
| R6.4 | Clicking Next or Previous (/item/{itemId}/next, /item/{itemId}/previous) across topic boundaries shall navigate smoothly even into locked paid modules (rendering the unlock/checkout prompt rather than failing with a 403/500 error). |
| R6.5 | The system shall persist per-lesson watch/reading progress (/lesson/progress) and completion state (/lesson/complete) in lesson\_progress, support optional drip release schedules (drip\_days, drip\_date), and display a course completion screen (/completion) once all lessons are finished. |

