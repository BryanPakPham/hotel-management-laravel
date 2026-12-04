@extends('layouts.customer')

@section('title', 'Giới thiệu khách sạn | Vinpearl')
@section('meta_description', 'Tìm hiểu không gian lưu trú, lựa chọn phòng và cách chúng tôi đồng hành cùng bạn trong mỗi kỳ nghỉ.')

@section('content')
    <div class="about-page">
        <section class="about-intro" id="about" aria-labelledby="about-title">
            <div class="container">
                <div class="about-intro__grid">
                    <div class="about-intro__copy" data-reveal>
                        <span class="section-eyebrow">CÂU CHUYỆN CỦA CHÚNG TÔI</span>
                        <h1 id="about-title">Một nơi để nghỉ ngơi, một khởi đầu cho hành trình đáng nhớ.</h1>
                        <p>
                            Chúng tôi tin rằng kỳ nghỉ dễ chịu bắt đầu từ những điều giản dị:
                            chọn được căn phòng phù hợp, biết rõ thông tin trước khi đặt và
                            có thể an tâm tận hưởng khoảng thời gian của mình.
                        </p>
                        <div class="about-intro__actions">
                            <a href="{{ route('rooms.index') }}" class="btn btn-brand">
                                Khám phá phòng nghỉ <i class="bi bi-arrow-right"></i>
                            </a>
                            <a href="{{ route('highlights') }}" class="about-text-link">
                                Xem điểm nổi bật <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="about-intro__visual" data-reveal data-reveal-delay="120">
                        <div class="about-visual__sun" aria-hidden="true"></div>
                        <div class="about-visual__content">
                            <span class="about-visual__eyebrow">VINPEARL</span>
                            <span class="about-visual__title">Your journey,<br>your story.</span>
                            <span class="about-visual__caption">Dành chỗ cho những khoảnh khắc của riêng bạn.</span>
                        </div>
                        <div class="about-visual__note">
                            <i class="bi bi-stars"></i>
                            <span>
                                <strong>Thoải mái theo cách của bạn</strong>
                                <small>Từ lựa chọn phòng đến ngày lưu trú</small>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="about-story container" aria-labelledby="about-story-title">
            <div class="about-story__label" data-reveal>
                <span class="section-eyebrow">TRẢI NGHIỆM LƯU TRÚ</span>
                <h2 id="about-story-title">Sự an tâm đến từ thông tin rõ ràng và sự chăm chút mỗi ngày.</h2>
            </div>
            <div class="about-story__body" data-reveal data-reveal-delay="100">
                <p>
                    Mỗi chuyến đi có một mục đích riêng — nghỉ ngơi, sum họp hay khám phá.
                    Vì vậy, chúng tôi xây dựng trải nghiệm đặt phòng để bạn dễ dàng xem loại
                    phòng, sức chứa, tiện nghi và mức giá trước khi đưa ra lựa chọn.
                </p>
                <p>
                    Trong thời gian lưu trú, các bước nhận phòng, ghi nhận dịch vụ và trả
                    phòng được phối hợp để hành trình của bạn thuận tiện hơn. Đội ngũ luôn
                    hướng đến sự chu đáo, tôn trọng và hỗ trợ đúng lúc.
                </p>
            </div>
        </section>

        <section class="about-values" aria-labelledby="about-values-title">
            <div class="container">
                <div class="about-section-heading" data-reveal>
                    <span class="section-eyebrow">ĐIỀU CHÚNG TÔI TRÂN TRỌNG</span>
                    <h2 id="about-values-title">Một kỳ nghỉ tốt được tạo nên từ nhiều điều nhỏ.</h2>
                    <p>Những ưu tiên định hình cách chúng tôi chuẩn bị trải nghiệm cho khách lưu trú.</p>
                </div>

                <div class="about-value-grid">
                    <article class="about-value-card" data-reveal data-reveal-delay="0">
                        <span class="about-value-card__number">01</span>
                        <i class="bi bi-house-heart"></i>
                        <h3>Không gian phù hợp</h3>
                        <p>Nhiều lựa chọn phòng với sức chứa và tiện nghi khác nhau để bạn cân nhắc theo nhu cầu.</p>
                    </article>
                    <article class="about-value-card" data-reveal data-reveal-delay="100">
                        <span class="about-value-card__number">02</span>
                        <i class="bi bi-eye"></i>
                        <h3>Thông tin minh bạch</h3>
                        <p>Hình ảnh, mô tả, giá phòng và ngày lưu trú được trình bày để bạn chủ động lựa chọn.</p>
                    </article>
                    <article class="about-value-card" data-reveal data-reveal-delay="200">
                        <span class="about-value-card__number">03</span>
                        <i class="bi bi-heart"></i>
                        <h3>Phục vụ tận tâm</h3>
                        <p>Từ lúc chuẩn bị nhận phòng đến khi kết thúc lưu trú, sự thoải mái của khách luôn được quan tâm.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="about-journey container" aria-labelledby="about-journey-title">
            <div class="about-journey__heading" data-reveal>
                <span class="section-eyebrow">BẮT ĐẦU THẬT DỄ DÀNG</span>
                <h2 id="about-journey-title">Từ ý định đi chơi đến kỳ nghỉ của bạn.</h2>
                <p>Chủ động với từng bước, để bạn dành nhiều thời gian hơn cho điều mình mong đợi.</p>
            </div>

            <div class="about-journey__steps">
                <article data-reveal data-reveal-delay="0">
                    <span>01</span>
                    <div>
                        <h3>Tìm không gian phù hợp</h3>
                        <p>Khám phá các loại phòng, sức chứa, tiện nghi và mức giá.</p>
                    </div>
                </article>
                <article data-reveal data-reveal-delay="100">
                    <span>02</span>
                    <div>
                        <h3>Chọn ngày lưu trú</h3>
                        <p>Kiểm tra tình trạng phòng theo ngày nhận và trả phòng dự kiến.</p>
                    </div>
                </article>
                <article data-reveal data-reveal-delay="200">
                    <span>03</span>
                    <div>
                        <h3>Theo dõi đặt phòng</h3>
                        <p>Xem mã đặt phòng và trạng thái yêu cầu trong tài khoản của bạn.</p>
                    </div>
                </article>
            </div>
        </section>

        <section class="about-cta" aria-labelledby="about-cta-title">
            <div class="container about-cta__inner" data-reveal>
                <div>
                    <span class="section-eyebrow">HÀNH TRÌNH CỦA BẠN BẮT ĐẦU TỪ ĐÂY</span>
                    <h2 id="about-cta-title">Hãy chọn một không gian dành cho kỳ nghỉ tiếp theo.</h2>
                </div>
                <a href="{{ route('rooms.index') }}" class="btn btn-light">
                    Tìm phòng phù hợp <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </section>
    </div>
@endsection
