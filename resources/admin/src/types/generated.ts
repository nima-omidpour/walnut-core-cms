export type ActivityChangeData = {
field: string,
before: string | null,
after: string | null,
};
export type ActivityData = {
id: number,
module: string,
event: string,
created_at: string,
user_id: number | null,
user_name: string | null,
subject: string | null,
changes: ActivityChangeData[],
};
export type AppearanceData = {
themes: ThemeData[],
active: string | null,
settings: ThemeSettingData[],
problems: string[],
};
export type AutosaveResultData = {
target: AutosaveTarget,
saved_at: string,
entry: EntryData,
};
export type AutosaveTarget = 'entry' | 'copy';
export type BackupData = {
name: string,
size: number,
created_at: string,
};
export type BackupsData = {
configured: boolean,
offsite_disk: string | null,
keep: number,
last_status: string | null,
last_at: string | null,
last_error: string | null,
last_offsite: string | null,
backups: BackupData[],
};
export type BlockChildrenData = {
allowed: string[] | null,
except: string[],
max: number | null,
};
export type BlockFieldData = {
name: string,
type: BlockFieldType,
label: string,
required: boolean,
default: any,
min: number | null,
max: number | null,
pattern: string | null,
options: (string| number)[] | null,
marks: RichTextMark[] | null,
fields: BlockFieldData[] | null,
};
export type BlockFieldType = 'string' | 'text' | 'rich_text' | 'integer' | 'boolean' | 'enum' | 'url' | 'media' | 'list';
export type BlockTypeData = {
name: string,
version: number,
label: string,
category: string,
fields: BlockFieldData[],
children: BlockChildrenData | null,
parents: string[] | null,
permission: string | null,
};
export type ContentFieldData = {
name: string,
type: ContentFieldType,
label: string,
required: boolean,
help: string | null,
options: ContentOptionData[] | null,
min: number | null,
max: number | null,
decimals: boolean,
fields: ContentFieldData[] | null,
of: string | null,
numbering: ListNumberingData | null,
pattern: string | null,
warning: string | null,
map: ContentFieldMapData | null,
};
export type ContentFieldGroupData = {
label: string,
fields: string[],
};
export type ContentFieldMapData = {
tiles: string,
credit: string,
credit_url: string | null,
latitude: number,
longitude: number,
fills: string[],
};
export type ContentFieldType = 'text' | 'textarea' | 'number' | 'boolean' | 'select' | 'url' | 'date' | 'media' | 'list' | 'reference';
export type ContentOptionData = {
value: string,
label: string,
};
export type ContentTypeData = {
name: string,
label: string,
singular_label: string,
built_in: boolean,
prefix: string | null,
hierarchical: boolean,
archive: boolean,
dated: boolean,
excerpt: boolean,
featured_image: boolean,
icon: string,
fields: ContentFieldData[],
taxonomies: string[],
templates: ContentOptionData[],
groups: ContentFieldGroupData[],
quick_create: boolean,
};
export type CurrentUserData = {
id: number,
name: string,
email: string,
mobile: string | null,
locale: string,
roles: string[],
permissions: string[],
two_factor: TwoFactorStatusData,
};
export type CursorPaginatedDataCollection<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type DashboardData = {
waiting: number,
widgets: DashboardWidgetData[],
};
export type DashboardEntryData = {
id: number,
type: string,
title: string,
at: string | null,
};
export type DashboardWidgetData = {
key: string,
column: unknown,
data: Record<string, any>,
};
export type DraftsCardData = {
entries: DashboardEntryData[],
total: number,
};
export type EmptyCardData = object;
export type EntryAbilitiesData = {
update: boolean,
publish: boolean,
delete: boolean,
};
export type EntryAuthorData = {
id: number,
name: string,
};
export type EntryAutosaveData = {
title: string,
slug: string | null,
excerpt: string | null,
content: any[],
fields: Record<string, any> | null,
terms: number[],
seo: SeoMetaData,
saved_at: string | null,
};
export type EntryData = {
id: number,
type: string,
locale: Locale,
title: string,
slug: string,
status: EntryStatus,
excerpt: string | null,
content: any[],
fields: Record<string, any> | null,
parent_id: number | null,
template: string | null,
author: EntryAuthorData | null,
terms: EntryTermData[],
seo: SeoMetaData,
published_at: string | null,
created_at: string | null,
updated_at: string | null,
deleted_at: string | null,
abilities: EntryAbilitiesData,
translations: EntryTranslationData[],
};
export type EntryPreviewLinkData = {
url: string,
expires_at: string,
};
export type EntryStatus = 'draft' | 'pending' | 'scheduled' | 'published';
export type EntrySummaryData = {
id: number,
type: string,
locale: Locale,
title: string,
slug: string,
status: EntryStatus,
excerpt: string | null,
parent_id: number | null,
author: EntryAuthorData | null,
terms: EntryTermData[],
published_at: string | null,
created_at: string | null,
updated_at: string | null,
deleted_at: string | null,
abilities: EntryAbilitiesData,
translation_outdated: boolean,
outdated_translations: Locale[],
};
export type EntryTermData = {
id: number,
name: string,
slug: string,
taxonomy: string,
};
export type EntryTranslationData = {
id: number,
locale: Locale,
title: string,
status: EntryStatus,
trashed: boolean,
};
export type FormChoiceData = {
id: number,
name: string,
};
export type FormConditionData = {
field: string,
value: string,
};
export type FormData = {
id: number,
key: string | null,
name: string,
registered: boolean,
available: boolean,
fields: FormFieldData[],
settings: FormSettingsData,
submissions_count: number,
unread_count: number,
updated_at: string | null,
};
export type FormFieldData = {
name: string,
type: FormFieldType,
label: string,
required: boolean,
placeholder: string | null,
help: string | null,
width: FormFieldWidth,
options: FormOptionData[],
max_length: number | null,
extensions: string[],
max_size_mb: number | null,
only_when: FormConditionData | null,
};
export type FormFieldType = 'text' | 'textarea' | 'email' | 'tel' | 'number' | 'select' | 'radio' | 'checkbox' | 'file';
export type FormFieldWidth = 'full' | 'half' | 'third';
export type FormFileData = {
label: string,
name: string,
size: number,
};
export type FormOptionData = {
value: string,
label: string,
};
export type FormSettingsData = {
submit_label: string | null,
success_message: string | null,
notify: string[],
captcha: boolean,
};
export type FormSubmissionData = {
id: number,
form_id: number,
values: FormValueData[],
files: FormFileData[],
source: string | null,
ip: string | null,
user_agent: string | null,
read: boolean,
created_at: string | null,
};
export type FormValueData = {
name: string,
label: string,
type: string,
value: string,
};
export type HealthCardData = {
checks: HealthCheckData[],
};
export type HealthCheckData = {
key: string,
status: unknown,
count: number | null,
at: string | null,
};
export type LanguageData = {
code: Locale,
label: string,
rtl: boolean,
main: boolean,
};
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type LibraryItemData = {
id: number,
name: string,
content: any[],
author: EntryAuthorData | null,
created_at: string | null,
updated_at: string | null,
};
export type ListNumberingData = {
group: string,
number: string,
};
export type Locale = 'fa' | 'ar' | 'en';
export type LogData = {
file: string | null,
files: string[],
lines: string[],
truncated: boolean,
};
export type MediaAbilitiesData = {
update: boolean,
delete: boolean,
};
export type MediaData = {
id: number,
name: string,
original_name: string,
extension: string,
mime_type: string | null,
kind: MediaKind,
size: number,
width: number | null,
height: number | null,
alt: string | null,
caption: string | null,
folder_id: number | null,
url: string,
thumb_url: string | null,
medium_url: string | null,
large_url: string | null,
uploader: MediaUploaderData | null,
created_at: string | null,
abilities: MediaAbilitiesData,
};
export type MediaFolderData = {
id: number,
name: string,
parent_id: number | null,
media_count: number,
};
export type MediaKind = 'image' | 'video' | 'audio' | 'document';
export type MediaSummaryData = {
files: number,
bytes: number,
max_upload_bytes: number,
extensions: string[],
};
export type MediaUploadData = {
id: string,
name: string,
size: number,
received: number,
chunk_size: number,
expires_at: string,
};
export type MediaUploaderData = {
id: number,
name: string,
};
export type MenuData = {
id: number,
name: string,
locale: Locale,
location: string | null,
items: MenuItemData[],
};
export type MenuEntryData = {
id: number,
title: string,
type: string,
status: EntryStatus,
published: boolean,
trashed: boolean,
path: string,
};
export type MenuItemData = {
id: number,
parent_id: number | null,
position: number,
label: string,
type: MenuLinkType,
entry: MenuEntryData | null,
url: string | null,
new_tab: boolean,
};
export type MenuLinkType = 'entry' | 'url';
export type MenuLocationData = {
key: string,
label: string,
menu_id: number | null,
};
export type MenuSummaryData = {
id: number,
name: string,
locale: Locale,
location: string | null,
items_count: number,
};
export type NeedsActionCardData = {
items: NeedsActionItemData[],
};
export type NeedsActionItemData = {
kind: string,
count: number,
type: string | null,
label: string | null,
};
export type NotFoundLogData = {
id: number,
path: string,
hits: number,
last_seen_at: string,
};
export type PaginatedDataCollection<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type RecoveryCodesData = {
recovery_codes: string[],
};
export type RedirectData = {
id: number,
from_path: string,
to_path: string,
status_code: number,
hits: number,
last_hit_at: string | null,
created_at: string | null,
};
export type RedirectImportProblemData = {
line: number,
message: string,
};
export type RedirectImportResultData = {
created: number,
updated: number,
skipped: number,
problems: RedirectImportProblemData[],
};
export type RevisionData = {
id: number,
title: string,
author: EntryAuthorData | null,
created_at: string | null,
};
export type RevisionDetailData = {
id: number,
title: string,
slug: string,
excerpt: string | null,
content: any[],
fields: Record<string, any> | null,
template: string | null,
terms: EntryTermData[],
seo: SeoMetaData,
author: EntryAuthorData | null,
created_at: string | null,
};
export type RichTextMark = 'bold' | 'italic' | 'underline' | 'strike' | 'code' | 'link';
export type RoleData = {
id: number,
name: string,
level: number,
is_system: boolean,
requires_two_factor: boolean,
permissions: string[],
users_count: number,
created_at: string | null,
updated_at: string | null,
};
export type RoleSummaryData = {
id: number,
name: string,
level: number,
};
export type ScheduledCardData = {
entries: DashboardEntryData[],
};
export type SeoMetaData = {
title: string | null,
description: string | null,
canonical: string | null,
robots: string | null,
og_image_id: number | null,
};
export type SettingFieldData = {
key: string,
type: SettingType,
widget: string,
secret: boolean,
nullable: boolean,
options: SettingOptionData[] | null,
};
export type SettingOptionData = {
value: string | number,
label: string,
};
export type SettingType = 'string' | 'integer' | 'float' | 'boolean' | 'array';
export type SettingsGroupData = {
name: string,
fields: SettingFieldData[],
values: Record<string, any>,
};
export type SystemCheckData = {
key: string,
status: string,
value: string | null,
};
export type SystemOverviewData = {
server: SystemCheckData[],
site: HealthCheckData[],
cms_version: string,
};
export type TaxonomyData = {
id: number,
key: string,
name: string,
hierarchical: boolean,
built_in: boolean,
terms: TaxonomyTermData[],
};
export type TaxonomyTermData = {
id: number,
name: string,
slug: string,
parent_id: number | null,
position: number,
};
export type TermData = {
id: number,
taxonomy_id: number,
parent_id: number | null,
name: string,
slug: string,
description: string | null,
position: number,
seo: SeoMetaData,
translations: TermTranslationData[],
};
export type TermTranslationData = {
locale: Locale,
name: string,
slug: string,
description: string | null,
};
export type ThemeData = {
slug: string,
name: string,
version: string | null,
description: string | null,
parent: string | null,
active: boolean,
problems: string[],
};
export type ThemeOptionData = {
value: string,
label: string,
};
export type ThemeSettingData = {
key: string,
type: string,
label: string,
default: string | boolean,
value: string | boolean,
options: ThemeOptionData[],
};
export type TranslationError = 'setup' | 'key' | 'credit' | 'model' | 'limit' | 'unavailable' | 'answer' | 'copy' | 'save';
export type TranslationOverviewData = {
automatic: boolean,
source_id: number | null,
translations: TranslationStateData[],
};
export type TranslationStateData = {
entry_id: number,
locale: Locale,
outdated: boolean,
translated: boolean,
status: TranslationStatus | null,
error: string | null,
};
export type TranslationStatus = 'queued' | 'running' | 'failed' | 'ready';
export type TwoFactorSetupData = {
secret: string,
qr_code: string,
};
export type TwoFactorStatusData = {
enabled: boolean,
required: boolean,
recovery_codes_left: number,
};
export type UserData = {
id: number,
name: string,
email: string,
mobile: string | null,
locale: string,
is_active: boolean,
roles: RoleSummaryData[],
two_factor_enabled: boolean,
last_login_at: string | null,
created_at: string | null,
updated_at: string | null,
};
