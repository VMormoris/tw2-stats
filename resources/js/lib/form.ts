/** What the server passes to the page of a form, which it sends again with an error when the form is wrong */
interface Form
{
    /** The only way to sign in */
    method?: 'password' | 'google';
    email?: string | null;
    error?: string | null;
}

export const form: Form = JSON.parse(document.getElementById('app')?.dataset.form ?? '{}');

/** Proves to the server that a form comes from the site */
export const csrf = document.querySelector<HTMLMetaElement>('meta[name=csrf-token]')?.content;
