import type { ComputedRef } from 'vue';
import { computed, reactive, watch } from 'vue';

/**
 * A check of one value: the message to show, or null when it passes.
 */
export type ValidationRule = (value: unknown) => string | null;

/**
 * The rules of each field. A function gives rules that depend on other
 * fields, such as invoice fields required only for a separate invoice.
 */
export type ValidationSchema<TData> = Partial<
    Record<keyof TData, ValidationRule[] | (() => ValidationRule[])>
>;

export type ValidationErrors<TData> = Partial<Record<keyof TData, string>>;

export type UseValidatorReturn<TData> = {
    errors: ValidationErrors<TData>;
    hasErrors: ComputedRef<boolean>;
    validate: (fields?: (keyof TData)[]) => boolean;
    validateField: (field: keyof TData) => boolean;
    touch: (field: keyof TData) => void;
    reset: () => void;
};

function isBlank(value: unknown): boolean {
    return (
        value === null ||
        value === undefined ||
        (typeof value === 'string' && value.trim() === '')
    );
}

/**
 * A rule that passes an empty value, so an optional field is checked
 * only once it is filled in; `required` makes it mandatory.
 */
function whenFilled(
    check: (value: string) => boolean,
    message: string,
): ValidationRule {
    return (value) =>
        isBlank(value) || check(String(value).trim()) ? null : message;
}

/**
 * Check a Polish tax number (NIP): ten digits whose weighted sum, modulo
 * 11, equals the last digit.
 */
function isTaxNumber(value: string): boolean {
    const digits = value.replace(/\D/g, '');

    if (digits.length !== 10) {
        return false;
    }

    const weights = [6, 5, 7, 2, 3, 4, 5, 6, 7];
    const checksum =
        weights.reduce(
            (sum, weight, index) => sum + weight * Number(digits[index]),
            0,
        ) % 11;

    return checksum === Number(digits[9]);
}

/**
 * The rules the shop forms use. Every rule except `required` passes an
 * empty value.
 */
export const rules = {
    required:
        (message = 'This field is required.'): ValidationRule =>
        (value) =>
            isBlank(value) || value === false ? message : null,
    maxLength: (max: number, message?: string): ValidationRule =>
        whenFilled(
            (value) => value.length <= max,
            message ?? `Use at most ${max} characters.`,
        ),
    email: (message = 'Enter a valid email address.'): ValidationRule =>
        whenFilled(
            (value) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value),
            message,
        ),
    phone: (
        message = 'Enter a 9-digit phone number, optionally with a country code.',
    ): ValidationRule =>
        whenFilled(
            (value) => /^(\+\d{2})?\d{9}$/.test(value.replace(/\s/g, '')),
            message,
        ),
    postalCode: (
        message = 'Enter a postal code in the 00-000 format.',
    ): ValidationRule =>
        whenFilled((value) => /^\d{2}-\d{3}$/.test(value), message),
    taxNumber: (message = 'Enter a valid 10-digit NIP.'): ValidationRule =>
        whenFilled(isTaxNumber, message),
};

/**
 * Validate a form in the page, without the browser's own validation. A
 * field is checked when it loses focus or when the whole form (or a part
 * of it) is validated; from then on it is checked again on every change,
 * so its error disappears as soon as it is fixed. The data must be
 * reactive, such as a form from useForm.
 */
export function useValidator<TData extends object>(
    data: TData,
    schema: ValidationSchema<TData>,
): UseValidatorReturn<TData> {
    const errors = reactive({}) as ValidationErrors<TData>;
    const touched = new Set<keyof TData>();

    const rulesOf = (field: keyof TData): ValidationRule[] => {
        const fieldRules = schema[field];

        return typeof fieldRules === 'function'
            ? fieldRules()
            : (fieldRules ?? []);
    };

    const validateField = (field: keyof TData): boolean => {
        const value = data[field];
        const message =
            rulesOf(field)
                .map((rule) => rule(value))
                .find((result) => result !== null) ?? null;

        if (message === null) {
            delete errors[field];
        } else {
            errors[field] = message;
        }

        return message === null;
    };

    const validate = (
        fields = Object.keys(schema) as (keyof TData)[],
    ): boolean =>
        fields
            .map((field) => {
                touched.add(field);

                return validateField(field);
            })
            .every(Boolean);

    const touch = (field: keyof TData): void => {
        touched.add(field);
        validateField(field);
    };

    const reset = (): void => {
        touched.clear();

        for (const field of Object.keys(errors) as (keyof TData)[]) {
            delete errors[field];
        }
    };

    // Any change counts, not only to a validated field: a rule may depend
    // on another field, such as a checkbox.
    watch(data, () => touched.forEach((field) => validateField(field)), {
        deep: true,
    });

    return {
        errors,
        hasErrors: computed(() => Object.keys(errors).length > 0),
        validate,
        validateField,
        touch,
        reset,
    };
}
