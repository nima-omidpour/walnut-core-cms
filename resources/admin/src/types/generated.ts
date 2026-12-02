export type CurrentUserData = {
id: number,
name: string,
email: string,
mobile: string | null,
locale: string,
roles: string[],
permissions: string[],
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
export type EntryStatus = 'draft' | 'pending' | 'scheduled' | 'published';
export type EntryType = 'page' | 'post';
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
export type Locale = 'fa' | 'en';
export type PaginatedDataCollection<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type RoleData = {
id: number,
name: string,
level: number,
is_system: boolean,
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
export type SettingType = 'string' | 'integer' | 'float' | 'boolean' | 'array';
export type UserData = {
id: number,
name: string,
email: string,
mobile: string | null,
locale: string,
is_active: boolean,
roles: RoleSummaryData[],
last_login_at: string | null,
created_at: string | null,
updated_at: string | null,
};
