// Copy buttons for code blocks in article text. Each block gets a bar above it with its language
// (when the block declares one, e.g. ```powershell) and a copy button; the bar sits outside the
// block's own scroll area, so it stays in place when long lines scroll sideways. Old Windows Live
// Writer snippets keep every line in its own <pre> inside one wrapper: they get one bar for the
// whole wrapper, and their line numbers (.lnum) are left out of the copied text.
(() => {
    const article = document.getElementById('article-content');
    if (!article) return;

    let texts = {};
    try {
        texts = JSON.parse(document.getElementById('d2-i18n')?.textContent || '{}').code || {};
    } catch {
        texts = {};
    }
    const COPY = texts.copy || 'Kopírovat';
    const COPIED = texts.copied || 'Zkopírováno';
    const FAILED = texts.failed || 'Stiskněte Ctrl+C';
    const LABEL = texts.label || 'Kopírovat kód';

    const LEGACY = '#codeSnippetWrapper, div.csharpcode';
    const LANGUAGES = {
        powershell: 'PowerShell', ps1: 'PowerShell', pwsh: 'PowerShell', bash: 'Bash', sh: 'Shell',
        shell: 'Shell', zsh: 'Shell', cmd: 'CMD', bat: 'Batch', batch: 'Batch', json: 'JSON',
        yaml: 'YAML', yml: 'YAML', xml: 'XML', html: 'HTML', css: 'CSS', js: 'JavaScript',
        javascript: 'JavaScript', ts: 'TypeScript', typescript: 'TypeScript', php: 'PHP', sql: 'SQL',
        kql: 'KQL', ini: 'INI', toml: 'TOML', csharp: 'C#', cs: 'C#', python: 'Python', py: 'Python',
        http: 'HTTP', markdown: 'Markdown', md: 'Markdown', twig: 'Twig', dockerfile: 'Dockerfile',
    };
    const ICON_COPY = '<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><rect x="5" y="5" width="8.5" height="8.5" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10.5 3.5V3a1.5 1.5 0 0 0-1.5-1.5H3A1.5 1.5 0 0 0 1.5 3v6A1.5 1.5 0 0 0 3 10.5h.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
    const ICON_DONE = '<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 8.5l3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    // One entry per block: the element the bar goes above, and the <pre> elements it holds.
    const blocks = [];
    article.querySelectorAll(LEGACY).forEach(box => {
        if (box.parentElement?.closest(LEGACY)) return;
        const pres = [...box.querySelectorAll('pre')];
        if (pres.length) blocks.push({box, pres, legacy: true});
    });
    article.querySelectorAll('pre').forEach(pre => {
        if (pre.parentElement?.closest(LEGACY) || !pre.textContent.trim()) return;
        blocks.push({box: pre, pres: [pre], legacy: pre.classList.contains('csharpcode') || pre.hasAttribute('style')});
    });

    const language = pres => {
        const el = pres[0].querySelector('code[class*="language-"]') || pres[0];
        const match = (el.className || '').match(/(?:^|\s)language-([\w#+-]+)/);
        if (!match) return '';
        const key = match[1].toLowerCase();
        return LANGUAGES[key] ?? (key === 'text' || key === 'plaintext' ? '' : key.toUpperCase());
    };

    // The code as written, without the trailing newline. Legacy snippets lose their line numbers:
    // .lnum spans (and the space after them), or plain "   1: " prefixes when every line carries
    // one, numbered 1, 2, 3… in order, so code that merely starts with digits is left alone.
    const codeText = (pres, legacy) => {
        const lines = pres.map(pre => {
            const copy = pre.cloneNode(true);
            const numbers = copy.querySelectorAll('.lnum');
            numbers.forEach(number => number.remove());
            return numbers.length ? copy.textContent.replace(/^ /gm, '') : copy.textContent;
        }).join(pres.length > 1 ? '\n' : '').replace(/\n+$/, '').split('\n');
        if (!legacy) return lines.join('\n');
        // Live Writer writes &nbsp; for spaces; a non-breaking space in a script can break it.
        const plain = lines.map(line => line.replace(/\u00a0/g, ' '));
        if (plain.every((line, i) => {
            const match = line.match(/^\s*(\d+):(?: |$)/);
            return match && Number(match[1]) === i + 1;
        })) {
            return plain.map(line => line.replace(/^\s*\d+:(?: |$)/, '')).join('\n');
        }
        return plain.join('\n');
    };

    const writeClipboard = async text => {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Older browsers or a denied permission: copy through a hidden, selected textarea.
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.cssText = 'position:fixed;inset:0 auto auto 0;opacity:0;pointer-events:none';
            document.body.append(area);
            area.select();
            let copied = false;
            try {
                copied = document.execCommand('copy');
            } catch {
                copied = false;
            }
            area.remove();
            return copied;
        }
    };

    const selectBlock = box => {
        const range = document.createRange();
        range.selectNodeContents(box);
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    };

    blocks.forEach(({box, pres, legacy}) => {
        const lang = language(pres);
        const wrapper = document.createElement('div');
        // Snippets whose lines carry their own (light) background keep it, with a matching bar;
        // everything else uses the theme's dark code look.
        const light = pres.some(pre => pre.style.backgroundColor);
        wrapper.className = 'd2-code' + (light ? ' d2-code--light' : '') + (legacy ? ' d2-code--legacy' : '');

        const bar = document.createElement('div');
        bar.className = 'd2-code-bar';

        const name = document.createElement('span');
        name.className = 'd2-code-lang';
        name.textContent = lang;
        name.translate = false;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'd2-code-copy';
        button.setAttribute('aria-label', lang ? `${LABEL} (${lang})` : LABEL);
        button.innerHTML = ICON_COPY + '<span></span>';
        const buttonText = button.querySelector('span');
        buttonText.textContent = COPY;

        const status = document.createElement('span');
        status.className = 'visually-hidden';
        status.setAttribute('role', 'status');

        let reset = 0;
        button.addEventListener('click', async () => {
            const copied = await writeClipboard(codeText(pres, legacy));
            if (!copied) selectBlock(box);
            const message = copied ? COPIED : FAILED;
            button.innerHTML = (copied ? ICON_DONE : ICON_COPY) + '<span></span>';
            button.querySelector('span').textContent = message;
            button.classList.toggle('is-copied', copied);
            status.textContent = message;
            clearTimeout(reset);
            reset = setTimeout(() => {
                button.innerHTML = ICON_COPY + '<span></span>';
                button.querySelector('span').textContent = COPY;
                button.classList.remove('is-copied');
                status.textContent = '';
            }, copied ? 2000 : 4000);
        });

        bar.append(name, button, status);
        box.before(wrapper);
        wrapper.append(bar, box);
    });
})();
