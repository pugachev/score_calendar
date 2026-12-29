// data-live の付いたフォームは、ページを読み込み直さずに送信して画面だけ差し替える。
// JavaScript が動かない場合も、普通のフォームとして送信される。
(() => {
    const notice = document.getElementById('notice');
    let queue = Promise.resolve();
    let waiting = 0;

    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-submit-on-change]')) event.target.form.requestSubmit();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('[data-live]')) return;
        event.preventDefault();

        // 続けてタップしても順番どおりに保存する。チェック以外は二重送信を防ぐ
        const isCheck = form.querySelector('[data-submit-on-change]') !== null;
        if (form.dataset.sending && !isCheck) return;
        form.dataset.sending = '1';

        const body = new FormData(form);
        notice.hidden = true;
        waiting++;
        queue = queue.then(() => send(form, body)).finally(() => waiting--);
    });

    async function send(form, body) {
        const flowing = form.dataset.live === 'flow';
        if (flowing) form.classList.add('is-flowing');

        try {
            const [response] = await Promise.all([
                fetch(form.action, { method: 'POST', body, headers: { Accept: 'text/html' } }),
                flowing ? new Promise((done) => setTimeout(done, 400)) : null,
            ]);

            // ログインが切れていたら、ログイン画面へ
            if (response.status === 419 || new URL(response.url).pathname === '/login') {
                location.reload();
                return;
            }
            if (!response.ok) throw new Error(response.status);

            const html = await response.text();
            // 後ろに保存待ちがあるときは、最後の結果だけを画面に出す
            if (waiting === 1) swap(html, form);
            else delete form.dataset.sending;
        } catch {
            delete form.dataset.sending;
            form.classList.remove('is-flowing');
            form.querySelectorAll('[data-submit-on-change]').forEach((box) => { box.checked = box.defaultChecked; });
            notice.textContent = '保存できませんでした。通信を確認して、もう一度お試しください。';
            notice.hidden = false;
        }
    }

    function swap(html, sentForm) {
        const screen = document.getElementById('screen');
        const next = new DOMParser().parseFromString(html, 'text/html').getElementById('screen');

        // 別の欄に書きかけの文章があれば残す
        const drafts = [...screen.querySelectorAll('input.input[id], textarea[id]')]
            .filter((field) => field.form !== sentForm && field.value !== field.defaultValue);
        const focused = document.activeElement?.id;

        screen.replaceChildren(...next.childNodes);

        drafts.forEach((old) => {
            const field = document.getElementById(old.id);
            if (field) field.value = old.value;
        });
        if (focused) document.getElementById(focused)?.focus({ preventScroll: true });
    }
})();
