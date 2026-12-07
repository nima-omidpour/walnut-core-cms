import { FormField } from '../../components/form/FormField';
import { Input } from '../../components/ui/input';

/** The six-digit code from an authenticator app: any digit set, the phone's one-time-code autofill. */
export function CodeField({ name, label }: { name: string; label: string }) {
    return (
        <FormField name={name} label={label} required>
            {({ value, ...rest }) => (
                <Input
                    {...rest}
                    value={typeof value === 'string' ? value : ''}
                    inputMode="numeric"
                    autoComplete="one-time-code"
                    dir="ltr"
                    maxLength={20}
                    className="text-center font-mono text-lg tracking-widest"
                    required
                />
            )}
        </FormField>
    );
}
