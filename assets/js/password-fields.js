/*
 * Small helpers for password inputs. They only improve comfort: every rule is
 * checked again on the server.
 *
 * Text is always written with textContent, never innerHTML, so nothing typed
 * by a user can be read as HTML.
 */

/** Adds a "Show / Hide" button to every input marked with data-password-toggle. */
function addVisibilityToggle(input) {
    const wrapper = document.createElement('div');
    wrapper.className = 'password-field';
    input.replaceWith(wrapper);
    wrapper.append(input);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle';
    button.textContent = 'Show';
    button.setAttribute('aria-label', 'Show the password');
    button.setAttribute('aria-pressed', 'false');

    button.addEventListener('click', () => {
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        button.textContent = visible ? 'Show' : 'Hide';
        button.setAttribute('aria-label', visible ? 'Show the password' : 'Hide the password');
        button.setAttribute('aria-pressed', String(!visible));
    });

    wrapper.append(button);
}

/** Tells the browser when the second password is different from the first. */
function watchConfirmation(confirmation, original) {
    const check = () => {
        const different = confirmation.value !== '' && confirmation.value !== original.value;
        confirmation.setCustomValidity(different ? 'The two passwords are different.' : '');
    };

    original.addEventListener('input', check);
    confirmation.addEventListener('input', check);
}

export function enhancePasswordFields(root) {
    root.querySelectorAll('input[data-password-toggle]').forEach(addVisibilityToggle);

    root.querySelectorAll('input[data-password-confirms]').forEach((confirmation) => {
        const original = root.getElementById(confirmation.dataset.passwordConfirms);
        if (original) {
            watchConfirmation(confirmation, original);
        }
    });
}
