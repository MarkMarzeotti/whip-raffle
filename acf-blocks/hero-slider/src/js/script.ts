declare const Swiper: any;

document.querySelectorAll<HTMLElement>( '.block-hero-slider__swiper' ).forEach( ( el ) => {
	new Swiper( el, {
		autoplay: {
			delay: 6000,
			disableOnInteraction: false,
		},
		slidesPerView: 1,
		speed: 500,
		effect: 'fade',
		fadeEffect: {
			crossFade: true,
		},
		navigation: {
			nextEl: el.querySelector<HTMLElement>( '.swiper-button-next' ),
			prevEl: el.querySelector<HTMLElement>( '.swiper-button-prev' ),
		},
	} );
} );
