import { EntryListPage } from '../features/entries/EntryListPage';

/** The list of a content type a module registered (task 3.2), at /content/{type}. */
export default function ContentTypePage({ type }: { type: string }) {
    return <EntryListPage type={type} />;
}
