import type {
    DraftsCardData,
    HealthCardData,
    NeedsActionCardData,
    ScheduledCardData,
} from '../../../types/generated';
import { registerDashboardWidget } from '../registry';
import { DraftsCard } from './DraftsCard';
import { HealthCard } from './HealthCard';
import { NeedsActionCard } from './NeedsActionCard';
import { QuickDraftCard } from './QuickDraftCard';
import { ScheduledCard } from './ScheduledCard';

// The core cards (task 1.21). A module registers its own the same way, with the key of its
// server-side DashboardWidget, from its admin entry point.
registerDashboardWidget<DraftsCardData>('drafts', DraftsCard);
registerDashboardWidget<NeedsActionCardData>('needs-action', NeedsActionCard);
registerDashboardWidget<ScheduledCardData>('scheduled', ScheduledCard);
registerDashboardWidget<HealthCardData>('health', HealthCard);
registerDashboardWidget<unknown>('quick-draft', QuickDraftCard);
