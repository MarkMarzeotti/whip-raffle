const videoLightboxes = document.querySelectorAll<HTMLElement>(
	'.video-control[data-micromodal-trigger]'
);

const modalOptions = {
	awaitOpenAnimation: true,
	awaitCloseAnimation: true,
	disableScroll: true,
};

const pauseInlineVideos = () => {
	document.querySelectorAll('.video-inline--no-autoplay').forEach((container) => {
		const noAutoplayIframe = container.querySelector<HTMLIFrameElement>('iframe');
		if (noAutoplayIframe) {
			noAutoplayIframe.src = '';
			noAutoplayIframe.classList.remove('visible');
		}
	});
};

if (videoLightboxes) {
	videoLightboxes.forEach((lightbox) => {
		lightbox.addEventListener('click', (e) => {
			e.preventDefault();
			const modalId = lightbox.dataset.micromodalTrigger;
			if (!modalId) return;

			const modal = document.getElementById(modalId);
			if (!modal) return;

			const iframe = modal.querySelector<HTMLIFrameElement>('iframe');
			if (iframe) {
				const videoSrc = iframe.getAttribute('data-src');
				if (videoSrc) {
					window.MicroModal.show(modalId, {
						...modalOptions,
						onShow: () => {
							iframe.src = videoSrc;
							pauseInlineVideos();
						},
						onClose: () => {
							iframe.src = '';
						},
					});
				}
				return;
			}

			const fileVideo = modal.querySelector<HTMLVideoElement>('video');
			if (fileVideo) {
				window.MicroModal.show(modalId, {
					...modalOptions,
					onShow: () => {
						fileVideo.play();
						pauseInlineVideos();
					},
					onClose: () => {
						fileVideo.pause();
						fileVideo.currentTime = 0;
					},
				});
			}
		});
	});
}
