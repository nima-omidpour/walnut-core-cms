import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type {
    FormChoiceData,
    FormData as FormDefinition,
    FormFieldData,
    FormSettingsData,
    FormSubmissionData,
} from '../../types/generated';

/** The form builder (docs/04, task 3.4). */
const FORMS_ENDPOINT = `${API_BASE}/forms`;

export const FORMS_KEY = ['forms'] as const;

export const formsQuery = queryOptions({
    queryKey: FORMS_KEY,
    queryFn: async (): Promise<FormDefinition[]> =>
        (await http.get<ApiItem<FormDefinition[]>>(FORMS_ENDPOINT)).data.data,
});

export function formQuery(id: number) {
    return queryOptions({
        queryKey: [...FORMS_KEY, id],
        queryFn: async (): Promise<FormDefinition> =>
            (await http.get<ApiItem<FormDefinition>>(`${FORMS_ENDPOINT}/${id}`)).data.data,
        retry: false,
    });
}

/** The names, for the form block's picker (also open to writers who may not read messages). */
export const formChoicesQuery = queryOptions({
    queryKey: [...FORMS_KEY, 'choices'],
    queryFn: async (): Promise<FormChoiceData[]> =>
        (await http.get<ApiItem<FormChoiceData[]>>(`${API_BASE}/form-options`)).data.data,
});

export type FormInput = {
    name: string;
    /** Left out for a module's form, whose fields are fixed in code. */
    fields?: Omit<FormFieldData, 'only_when'>[];
    settings: FormSettingsData;
};

export async function saveForm(id: number | null, input: FormInput): Promise<FormDefinition> {
    const response =
        id === null
            ? await http.post<ApiItem<FormDefinition>>(FORMS_ENDPOINT, input)
            : await http.patch<ApiItem<FormDefinition>>(`${FORMS_ENDPOINT}/${id}`, input);
    return response.data.data;
}

export async function deleteForm(id: number): Promise<void> {
    await http.delete(`${FORMS_ENDPOINT}/${id}`);
}

export function submissionsEndpoint(formId: number): string {
    return `${FORMS_ENDPOINT}/${formId}/submissions`;
}

/** Reading one message marks it read. */
export async function readSubmission(formId: number, id: number): Promise<FormSubmissionData> {
    return (await http.get<ApiItem<FormSubmissionData>>(`${submissionsEndpoint(formId)}/${id}`))
        .data.data;
}

export async function bulkSubmissions(
    formId: number,
    action: 'delete' | 'mark_read',
    ids: number[],
): Promise<number> {
    return (
        await http.post<ApiItem<{ affected: number }>>(`${submissionsEndpoint(formId)}/bulk`, {
            action,
            ids,
        })
    ).data.data.affected;
}

/** Fetches a file with the session and hands it to the browser as a download. */
async function download(url: string, name: string): Promise<void> {
    const blob = (await http.get<Blob>(url, { responseType: 'blob' })).data;
    const href = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = href;
    link.download = name;
    document.body.append(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(href);
}

export function downloadExport(formId: number): Promise<void> {
    return download(`${submissionsEndpoint(formId)}/export`, `form-${formId}.csv`);
}

export function downloadAttachment(
    formId: number,
    submissionId: number,
    index: number,
    name: string,
): Promise<void> {
    return download(`${submissionsEndpoint(formId)}/${submissionId}/files/${index}`, name);
}
