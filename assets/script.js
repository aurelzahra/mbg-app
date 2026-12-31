function togglePassword(id, button) {
    const input = document.getElementById(id);

    if (input.type === "password") {
        input.type = "text";
        button.innerHTML = `
            <svg viewBox="0 0 24 24" width="20" height="20"
                fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5
                    c5 0 9 7 9 7a15 15 0 0 1-3.1 3.8"/>
                <path d="M6.6 6.6C4.1 8.2 3 12 3 12
                    s4 7 9 7a9.8 9.8 0 0 0 4-.9"/>
            </svg>`;
    } else {
        input.type = "password";
        button.innerHTML = `
            <svg viewBox="0 0 24 24" width="20" height="20"
                fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>`;
    }
}