import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

export default function TextareaField({
    id,
    name,
    label,
    error,
    required = false,
    rows = 3,
    placeholder,
}: {
    id: string;
    name: string;
    label: string;
    error?: string;
    required?: boolean;
    rows?: number;
    placeholder?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <textarea
                id={id}
                name={name}
                rows={rows}
                required={required}
                maxLength={10000}
                placeholder={placeholder}
                className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
            />
            <InputError message={error} />
        </div>
    );
}
