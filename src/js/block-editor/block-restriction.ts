const {
	data: { select, subscribe },
} = wp;

class BlockRestriction {
	private readonly highlightClass = 'block-restriction-invalid';
	private lastSaveState = false;

	init() {
		this.addSaveDetection();
	}

	private getRestrictedBlocksForPostType(postType: string): string[] {
		if (!window.impTopLevelBlockRestrictions) {
			return [];
		}
		return window.impTopLevelBlockRestrictions[postType] || [];
	}

	private addSaveDetection() {
		// Subscribe only to save state changes
		subscribe(() => {
			const editor = select('core/editor');
			if (!editor) {
				return;
			}

			const isSavingPost = editor.isSavingPost();
			const isAutosavingPost = editor.isAutosavingPost();

			if (isSavingPost && !isAutosavingPost && !this.lastSaveState) {
				this.lastSaveState = true;
				this.showHighlightingOnSave();
			} else if (!isSavingPost && this.lastSaveState) {
				this.lastSaveState = false;
			}
		});
	}

	private showHighlightingOnSave() {
		try {
			const editor = select('core/editor');
			const blockEditor = select('core/block-editor');

			if (!editor || !blockEditor) {
				return;
			}

			const currentPostType = editor.getCurrentPostType();
			const restrictedBlockNames = this.getRestrictedBlocksForPostType(currentPostType);

			// If no restrictions defined for this post type, skip
			if (restrictedBlockNames.length === 0) {
				return;
			}

			const blocks = blockEditor.getBlocks();
			const restrictedBlocks = this.getRestrictedTopLevelBlocks(blocks, restrictedBlockNames);

			if (restrictedBlocks.length > 0) {
				this.highlightRestrictedBlocks(restrictedBlocks);
			}
		} catch (error) {
			// Silently handle errors to avoid breaking the editor
		}
	}

	private getRestrictedTopLevelBlocks(
		blocks: Array<{ clientId: string; name: string }>,
		restrictedBlockNames: string[]
	) {
		return blocks.filter((block) => this.isBlockRestricted(block.name, restrictedBlockNames));
	}

	private isBlockRestricted(blockName: string, restrictedPatterns: string[]): boolean {
		// Allow core/block (reusable blocks) even if core/* is restricted
		if (blockName === 'core/block') {
			return false;
		}

		return restrictedPatterns.some((pattern) => {
			// Handle wildcard patterns (e.g., "core/*")
			if (pattern.includes('*')) {
				const regexPattern = pattern.replace(/\*/g, '.*');
				const regex = new RegExp(`^${regexPattern}$`);
				return regex.test(blockName);
			}

			// Exact match
			return pattern === blockName;
		});
	}

	private highlightRestrictedBlocks(blocks: Array<{ clientId: string; name: string }>) {
		// Remove existing highlights first
		this.clearAllHighlights();

		// Add highlights to restricted blocks
		blocks.forEach((block, index) => {
			this.highlightBlock(block.clientId);

			// Focus the first highlighted block
			if (index === 0) {
				this.focusBlock(block.clientId);
			}
		});
	}

	private highlightBlock(clientId: string) {
		const blockElement = document.querySelector(`[data-block="${clientId}"]`);
		if (blockElement) {
			blockElement.classList.add(this.highlightClass);
		}
	}

	private focusBlock(clientId: string) {
		const blockElement = document.querySelector(`[data-block="${clientId}"]`);
		if (blockElement) {
			blockElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}
	}

	private clearAllHighlights() {
		const highlightedElements = document.querySelectorAll(`.${this.highlightClass}`);
		highlightedElements.forEach((element) => {
			element.classList.remove(this.highlightClass);
		});
	}
}

export default new BlockRestriction();
