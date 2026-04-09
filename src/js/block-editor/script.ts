import blockVariations from './block-variations';
import ContentWidth from './content-width';
import './module-pattern-cat';
import Theme from './theme';
import BlockCounter from './block-count';
import BlockRestriction from './block-restriction';
import AcfBlockSpacing from './acf-block-spacing';

blockVariations.init();
ContentWidth.addContentWidth();
Theme.addTheme();
BlockCounter.init();
BlockRestriction.init();
AcfBlockSpacing.init();
