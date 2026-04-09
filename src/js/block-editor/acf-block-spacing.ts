/**
 * ACF Block Spacing
 *
 * Moves spacing styles from the ACF block wrapper to the actual block element
 * in the Gutenberg editor so custom spacing appears correctly.
 */
class AcfBlockSpacing {
	init() {
		wp.domReady(() => {
			// Wait for editor to be ready
			if (wp.data && wp.data.subscribe) {
				wp.data.subscribe(() => {
					this.applySpacingToBlocks();
				});
			}

			// Initial application
			this.applySpacingToBlocks();
		});
	}

	applySpacingToBlocks() {
		// Find all ACF block wrappers in the editor
		const acfBlocks = document.querySelectorAll('[data-type^="acf/"]');

		acfBlocks.forEach((wrapper: Element) => {
			const blockElement = wrapper.querySelector('*:first-child');
			if (!blockElement) return;

			const wrapperElement = wrapper as HTMLElement;
			const blockHTMLElement = blockElement as HTMLElement;
			const styleAttr = wrapperElement.getAttribute('style') || '';

			// Extract padding styles from wrapper
			const paddingTopMatch = styleAttr.match(/padding-top:\s*([^;]+);?/);
			const paddingBottomMatch = styleAttr.match(/padding-bottom:\s*([^;]+);?/);

			// Handle padding-top
			if (paddingTopMatch && !paddingTopMatch[1].includes('--wp--preset--spacing--default')) {
				blockHTMLElement.style.setProperty('padding-top', paddingTopMatch[1].trim());
			} else {
				// No padding-top in wrapper means it was reset - remove from block element
				blockHTMLElement.style.removeProperty('padding-top');
			}

			// Handle padding-bottom
			if (
				paddingBottomMatch &&
				!paddingBottomMatch[1].includes('--wp--preset--spacing--default')
			) {
				blockHTMLElement.style.setProperty('padding-bottom', paddingBottomMatch[1].trim());
			} else {
				// No padding-bottom in wrapper means it was reset - remove from block element
				blockHTMLElement.style.removeProperty('padding-bottom');
			}
		});
	}
}

export default new AcfBlockSpacing();
