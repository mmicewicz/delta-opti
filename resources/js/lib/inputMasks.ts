/**
 * Masks shape what the buyer types while they type: anything that does
 * not fit is dropped and the separators are added on the fly.
 */
export type InputMask = (value: string) => string;

function groupsOfThree(digits: string): string {
    return digits.match(/.{1,3}/g)?.join(' ') ?? '';
}

/**
 * A Polish phone number, "123 456 789", optionally with a country code:
 * "+48 123 456 789".
 */
export const phoneMask: InputMask = (value) => {
    const digits = value.replace(/\D/g, '');

    if (!value.trimStart().startsWith('+')) {
        return groupsOfThree(digits.slice(0, 9));
    }

    const countryCode = `+${digits.slice(0, 2)}`;
    const number = groupsOfThree(digits.slice(2, 11));

    return number === '' ? countryCode : `${countryCode} ${number}`;
};

/**
 * A Polish postal code: "00-950".
 */
export const postalCodeMask: InputMask = (value) => {
    const digits = value.replace(/\D/g, '').slice(0, 5);

    return digits.length > 2
        ? `${digits.slice(0, 2)}-${digits.slice(2)}`
        : digits;
};

/**
 * A Polish tax number (NIP): ten digits.
 */
export const taxNumberMask: InputMask = (value) =>
    value.replace(/\D/g, '').slice(0, 10);
