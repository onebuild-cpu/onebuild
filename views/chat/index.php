<?php
$base = '';
if (isset($GLOBALS['base'])) {
    $base = preg_replace('#/public$#i', '', (string) $GLOBALS['base']);
} elseif (isset($baseUrl)) {
    $base = rtrim((string) $baseUrl, '/');
}
$baseUrl = rtrim((string) $base, '/');

$nonce = '';
if (isset($GLOBALS['csp_nonce'])) {
    $nonce = (string) $GLOBALS['csp_nonce'];
}
$nonceAttr = $nonce !== '' ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '';

function onebuildRenderFormattedText(string $text): string {
    $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $bolded = preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', $escaped);
    $baseStr = $bolded !== null ? $bolded : $escaped;
    // Mask markdown links [label](https://...)
    $mdLinked = preg_replace_callback(
        '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/i',
        function (array $m): string {
            return '<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer" class="onebuild-chat-link">' . $m[1] . '</a>';
        },
        $baseStr
    );
    $baseStr = $mdLinked !== null ? $mdLinked : $baseStr;
    // Auto-link remaining bare URLs and mask Admin's wa.me URL
    $linked = preg_replace_callback(
        '~(?<!href=")(https?://[^\s<]+)~i',
        function (array $m): string {
            $url = $m[1];
            $label = (stripos($url, 'wa.me/6281234567890') !== false)
                ? 'chat WhatsApp ke Admin'
                : $url;
            return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" class="onebuild-chat-link">' . $label . '</a>';
        },
        $baseStr
    );
    return $linked !== null ? $linked : $baseStr;
}

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>
<style<?= $nonceAttr ?>>
  .onebuild-chat-page {
    min-height: calc(100vh - 180px);
    background: #ffffff;
    color: #1f2937;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    padding: 28px 16px 40px;
  }
  .onebuild-chat-shell {
    width: 100%;
    max-width: 780px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
  }
  .onebuild-chat-thread {
    display: flex;
    flex-direction: column;
    gap: 18px;
    max-height: 58vh;
    overflow-y: auto;
    padding: 4px 6px 12px 2px;
    scroll-behavior: smooth;
  }
  .onebuild-msg-row-user {
    display: flex;
    justify-content: flex-end;
  }
  .onebuild-msg-bubble-user {
    background: #f3f4f6;
    color: #1f2937;
    padding: 13px 18px;
    border-radius: 22px;
    max-width: 78%;
    font-size: 0.97rem;
    line-height: 1.55;
    white-space: pre-line;
  }
  .onebuild-msg-row-bot {
    display: flex;
    justify-content: flex-start;
  }
  .onebuild-msg-text-bot {
    color: #1f2937;
    max-width: 92%;
    font-size: 0.98rem;
    line-height: 1.65;
    white-space: pre-line;
  }
  .onebuild-chat-link {
    color: #16a34a;
    font-weight: 600;
    text-decoration: underline;
  }
  .onebuild-chat-link:hover {
    color: #15803d;
  }
  .onebuild-composer-wrap {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 26px;
    box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
    padding: 12px 14px 12px 18px;
  }
  .onebuild-composer-form {
    display: flex;
    align-items: flex-end;
    gap: 10px;
  }
  .onebuild-composer-input {
    flex: 1;
    border: 0;
    outline: none;
    resize: none;
    background: transparent;
    font-size: 0.98rem;
    line-height: 1.5;
    color: #111827;
    min-height: 28px;
    max-height: 160px;
    padding: 4px 0;
  }
  .onebuild-send-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 0;
    background: #93c5fd;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background-color 0.15s ease, transform 0.12s ease;
  }
  .onebuild-send-btn.ready {
    background: #2563eb;
  }
  .onebuild-send-btn:hover {
    transform: translateY(-1px);
  }
  .onebuild-chat-footnote {
    text-align: center;
    font-size: 0.78rem;
    color: #6b7280;
    margin-top: 8px;
  }
  /* OneBuild_MD_TABLE_CSS */
  .onebuild-table-wrap { width: 100%; overflow-x: auto; margin: 10px 0; }
  .onebuild-chat-table { width: 100%; border-collapse: collapse; font-size: 0.92rem; background: #fff; }
  .onebuild-chat-table th, .onebuild-chat-table td { border: 1px solid #dbe2ea; padding: 8px 10px; text-align: left; vertical-align: top; }
  .onebuild-chat-table thead th { background: #f1f5f9; font-weight: 600; color: #0f172a; }
  .onebuild-chat-table tbody tr:nth-child(even) td { background: #f8fafc; }
</style>

<div class="onebuild-chat-page">
  <div class="onebuild-chat-shell">
    <div id="onebuildChatThread" class="onebuild-chat-thread" aria-live="polite">
      <?php foreach ($messages as $m): ?>
        <?php if (($m['sender'] ?? '') === 'user'): ?>
          <div class="onebuild-msg-row-user">
            <div class="onebuild-msg-bubble-user"><?= htmlspecialchars((string) $m['message'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        <?php else: ?>
          <div class="onebuild-msg-row-bot">
            <div class="onebuild-msg-text-bot"><?= onebuildRenderFormattedText((string) $m['message']) ?></div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <div>
      <div class="onebuild-composer-wrap">
        <form id="onebuildChatForm" class="onebuild-composer-form">
          <textarea
            id="onebuildChatInput"
            class="onebuild-composer-input"
            rows="1"
            placeholder="Tanya info OneBuild, harga, test drive, atau ketik nama / no. WA..."
            required
          ></textarea>
          <button type="submit" id="onebuildSendBtn" class="onebuild-send-btn" aria-label="Kirim pesan">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="12" y1="19" x2="12" y2="5"></line>
              <polyline points="5 12 12 5 19 12"></polyline>
            </svg>
          </button>
        </form>
      </div>
      <div class="onebuild-chat-footnote">
        Asisten OneBuild · Percakapan dapat diteruskan ke <a href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer" class="onebuild-chat-link">Admin (081234567890)</a>
      </div>
    </div>
  </div>
</div>

<script<?= $nonceAttr ?>>
(function() {
  const form = document.getElementById('onebuildChatForm');
  const input = document.getElementById('onebuildChatInput');
  const sendBtn = document.getElementById('onebuildSendBtn');
  const thread = document.getElementById('onebuildChatThread');
  const sendUrl = <?= json_encode($baseUrl . '/chat/send') ?>;

  function syncInputUi() {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 160) + 'px';
    if (input.value.trim().length > 0) {
      sendBtn.classList.add('ready');
    } else {
      sendBtn.classList.remove('ready');
    }
  }

  function scrollThreadToBottom() {
    thread.scrollTop = thread.scrollHeight;
  }

  // OneBuild_MD_TABLE_RENDERER
  function renderInlineFormatted(container, text) {
    const parts = String(text || '').split(/<br\s*\/?>/gi);
    parts.forEach((part, idx) => {
      if (idx > 0) container.appendChild(document.createElement('br'));
      const tokenRegex = /(\[[^\]]+\]\(https?:\/\/[^\s)]+\)|\*\*[^*]+\*\*|https?:\/\/[^\s]+)/gi;
      let lastIndex = 0;
      let match;
      while ((match = tokenRegex.exec(part)) !== null) {
        if (match.index > lastIndex) {
          container.appendChild(document.createTextNode(part.slice(lastIndex, match.index)));
        }
        const token = match[0];
        const mdLink = token.match(/^\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)$/i);
        if (mdLink) {
          const a = document.createElement('a');
          a.href = mdLink[2];
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          a.className = 'onebuild-chat-link';
          a.textContent = mdLink[1];
          container.appendChild(a);
        } else if (/^https?:\/\//i.test(token)) {
          const a = document.createElement('a');
          a.href = token;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          a.className = 'onebuild-chat-link';
          a.textContent = /wa\.me\/6281234567890/i.test(token) ? 'chat WhatsApp ke Admin' : token;
          container.appendChild(a);
        } else if (/^\*\*[^*]+\*\*$/.test(token)) {
          const strong = document.createElement('strong');
          strong.textContent = token.slice(2, -2);
          container.appendChild(strong);
        }
        lastIndex = match.index + token.length;
      }
      if (lastIndex < part.length) {
        container.appendChild(document.createTextNode(part.slice(lastIndex)));
      }
    });
  }

  function parseTableRow(line) {
    return line.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map(c => c.trim());
  }

  function isTableSeparator(line) {
    return /^\s*\|?(\s*:?-{2,}:?\s*\|)+\s*:?-{2,}:?\s*\|?\s*$/.test(line);
  }

  function renderFormattedNode(container, text) {
    const lines = String(text || '').replace(/\r\n/g, '\n').split('\n');
    let i = 0;
    let textBuf = [];

    function flushText() {
      if (!textBuf.length) return;
      renderInlineFormatted(container, textBuf.join('\n'));
      textBuf = [];
    }

    while (i < lines.length) {
      const line = lines[i];
      const next = lines[i + 1] || '';
      if (line.includes('|') && isTableSeparator(next)) {
        flushText();
        const wrap = document.createElement('div');
        wrap.className = 'onebuild-table-wrap';
        const table = document.createElement('table');
        table.className = 'onebuild-chat-table';

        const thead = document.createElement('thead');
        const trH = document.createElement('tr');
        parseTableRow(line).forEach(cell => {
          const th = document.createElement('th');
          renderInlineFormatted(th, cell);
          trH.appendChild(th);
        });
        thead.appendChild(trH);
        table.appendChild(thead);

        const tbody = document.createElement('tbody');
        i += 2;
        while (i < lines.length && lines[i].trim() !== '' && lines[i].includes('|')) {
          const tr = document.createElement('tr');
          parseTableRow(lines[i]).forEach(cell => {
            const td = document.createElement('td');
            renderInlineFormatted(td, cell);
            tr.appendChild(td);
          });
          tbody.appendChild(tr);
          i++;
        }
        table.appendChild(tbody);
        wrap.appendChild(table);
        container.appendChild(wrap);
        continue;
      }
      textBuf.push(line);
      i++;
    }
    flushText();
  }

  function appendBubble(sender, text) {
    const row = document.createElement('div');
    if (sender === 'user') {
      row.className = 'onebuild-msg-row-user';
      const bubble = document.createElement('div');
      bubble.className = 'onebuild-msg-bubble-user';
      bubble.textContent = text;
      row.appendChild(bubble);
    } else {
      row.className = 'onebuild-msg-row-bot';
      const botText = document.createElement('div');
      botText.className = 'onebuild-msg-text-bot';
      renderFormattedNode(botText, text);
      row.appendChild(botText);
    }
    thread.appendChild(row);
    scrollThreadToBottom();
    return row;
  }

  input.addEventListener('input', syncInputUi);

  input.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      form.requestSubmit();
    }
  });

  form.addEventListener('submit', async function(e) {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;

    appendBubble('user', text);
    input.value = '';
    syncInputUi();

    const typingRow = appendBubble('assistant', 'Mengetik jawaban...');
    sendBtn.disabled = true;

    try {
      const res = await fetch(sendUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: text })
      });
      const data = await res.json();
      typingRow.remove();

      if (data && data.ok && data.reply) {
        appendBubble('assistant', data.reply);
      } else {
        appendBubble('assistant', (data && data.error) ? data.error : 'Maaf, asisten sedang ada kendala sebentar. Kakak bisa langsung WhatsApp Admin (081234567890) di https://wa.me/6281234567890 ya.');
      }
    } catch (err) {
      typingRow.remove();
      appendBubble('assistant', 'Maaf, koneksi sedang ada kendala sebentar. Kakak bisa langsung WhatsApp Admin (081234567890) di https://wa.me/6281234567890 ya.');
    } finally {
      sendBtn.disabled = false;
      input.focus();
    }
  });

  syncInputUi();
  scrollThreadToBottom();
})();
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>