// ContaPro: widget para o app Scriptable (iOS).
// Copie este script pela página Perfil > Widgets do iPhone, que preenche o endereço.
const BASE_URL = '__CONTAPRO_URL__';
const TOKEN_KEY = `contapro.token.${BASE_URL}`;
const CACHE_KEY = `contapro.summary.${BASE_URL}`;
const HIDE_KEY = `contapro.hide.${BASE_URL}`;

const NAVY = new Color('#101C35');
const PANEL = new Color('#1E2C4D');
const TRACK = new Color('#2B3A5C');
const TEXT = new Color('#F1F5F9');
const MUTED = new Color('#CBD5E1');
const MINT = new Color('#20D5B0');
const MASK = 'R$ ••••';

const read = key => (Keychain.contains(key) ? Keychain.get(key) : null);
const forget = key => { if (Keychain.contains(key)) Keychain.remove(key); };

async function call(path, { method = 'GET', body = null, token = null } = {}) {
    const request = new Request(`${BASE_URL}/api/v1/widget/${path}`);
    request.method = method;
    request.timeoutInterval = 15;
    request.headers = {
        Accept: 'application/json',
        ...(body ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
    };
    if (body) request.body = JSON.stringify(body);
    const text = await request.loadString();
    let data = null;
    try { data = JSON.parse(text); } catch { data = null; }
    return { status: request.response.statusCode, data };
}

async function notify(title, message) {
    const alert = new Alert();
    alert.title = title;
    alert.message = message;
    alert.addAction('OK');
    await alert.presentAlert();
}

async function pair() {
    const alert = new Alert();
    alert.title = 'Conectar ao ContaPro';
    alert.message = 'Digite o código exibido em Perfil > Widgets do iPhone.';
    alert.addTextField('XXXX-XXXX');
    alert.addAction('Conectar');
    alert.addCancelAction('Cancelar');
    if (await alert.presentAlert() === -1) return false;
    try {
        const { status, data } = await call('pair', { method: 'POST', body: { code: alert.textFieldValue(0) } });
        if (status === 201 && data?.token) {
            Keychain.set(TOKEN_KEY, data.token);
            return true;
        }
        await notify('Não foi possível conectar', status === 429
            ? 'Muitas tentativas. Aguarde um minuto.'
            : data?.message ?? 'O ContaPro não respondeu como esperado.');
    } catch {
        await notify('Sem conexão', 'Confira se o iPhone consegue abrir o ContaPro no Safari.');
    }
    return false;
}

// Usa o último resumo guardado quando a rede falha; a chave revogada apaga tudo.
async function loadSummary() {
    const token = read(TOKEN_KEY);
    if (!token) return { state: 'disconnected' };
    try {
        const { status, data } = await call('summary', { token });
        if (status === 401) {
            forget(TOKEN_KEY);
            forget(CACHE_KEY);
            return { state: 'disconnected' };
        }
        if (status === 200 && data?.updated_at) {
            Keychain.set(CACHE_KEY, JSON.stringify(data));
            return { state: 'ready', summary: data, stale: false };
        }
    } catch {
        // Segue para o último resumo guardado.
    }
    const cached = read(CACHE_KEY);
    return cached ? { state: 'ready', summary: JSON.parse(cached), stale: true } : { state: 'offline' };
}

const isHidden = summary => summary.hide_values || read(HIDE_KEY) === '1';
const money = (summary, value) => {
    if (isHidden(summary)) return MASK;
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: summary.currency }).format(Number(value));
};
const percent = value => (value === null ? 'Sem receitas' : `${Math.round(Number(value))}%`);
const dailyText = summary => (summary.has_budget ? `${money(summary, summary.daily_budget)} por dia` : 'Sem orçamento ativo');

function moment(summary, stale) {
    const date = new Date(summary.updated_at);
    const pad = number => String(number).padStart(2, '0');
    const time = `${pad(date.getHours())}:${pad(date.getMinutes())}`;
    const day = date.toDateString() === new Date().toDateString() ? '' : `${pad(date.getDate())}/${pad(date.getMonth() + 1)} `;
    return `${stale ? 'Sem conexão, ' : ''}${day}${time}`;
}

function label(container, value, { size = 12, color = MUTED, medium = false } = {}) {
    const text = container.addText(value);
    text.font = medium ? Font.semiboldSystemFont(size) : Font.systemFont(size);
    text.textColor = color;
    text.lineLimit = 1;
    text.minimumScaleFactor = 0.6;
    return text;
}

function metric(container, name, value) {
    const stack = container.addStack();
    stack.layoutVertically();
    label(stack, name);
    label(stack, value, { size: 16, color: TEXT, medium: true });
}

// O widget não executa código no toque: o olho abre o script no Scriptable, que troca a preferência.
function eye(container) {
    const url = URLScheme.forRunningScript();
    const button = container.addStack();
    button.url = `${url}${url.includes('?') ? '&' : '?'}action=toggle`;
    button.setPadding(4, 10, 4, 0);
    const icon = button.addImage(SFSymbol.named(read(HIDE_KEY) === '1' ? 'eye.slash' : 'eye').image);
    icon.imageSize = new Size(18, 18);
    icon.tintColor = TEXT;
}

function header(widget, summary, stale, { toggle = false } = {}) {
    const row = widget.addStack();
    row.centerAlignContent();
    label(row, 'ContaPro', { size: 13, color: TEXT, medium: true });
    row.addSpacer();
    label(row, moment(summary, stale), { size: 11 });
    // Com os valores ocultos no ContaPro, o servidor não os envia e o olho não teria o que mostrar.
    if (toggle && !summary.hide_values) eye(row);
}

function progressBar(widget, progress) {
    const width = 300;
    const height = 6;
    const ratio = Math.min(Math.max(Number(progress) / 100, 0), 1);
    const context = new DrawContext();
    context.size = new Size(width, height);
    context.opaque = false;
    context.respectScreenScale = true;
    const bar = (barWidth, color) => {
        const path = new Path();
        path.addRoundedRect(new Rect(0, 0, barWidth, height), height / 2, height / 2);
        context.addPath(path);
        context.setFillColor(color);
        context.fillPath();
    };
    bar(width, TRACK);
    if (ratio > 0) bar(Math.max(width * ratio, height), MINT);
    widget.addImage(context.getImage());
}

function action(container, title, symbol, path) {
    const button = container.addStack();
    button.url = `${BASE_URL}${path}`;
    button.backgroundColor = PANEL;
    button.cornerRadius = 10;
    button.setPadding(9, 10, 9, 10);
    button.centerAlignContent();
    button.addSpacer();
    const icon = button.addImage(SFSymbol.named(symbol).image);
    icon.imageSize = new Size(13, 13);
    icon.tintColor = TEXT;
    button.addSpacer(5);
    label(button, title, { color: TEXT });
    button.addSpacer();
}

function small(widget, summary, stale) {
    label(widget, 'ContaPro', { size: 13, color: TEXT, medium: true });
    widget.addSpacer();
    label(widget, 'Disponível');
    label(widget, money(summary, summary.available_balance), { size: 23, color: TEXT, medium: true });
    widget.addSpacer(4);
    label(widget, dailyText(summary), { color: MINT });
    widget.addSpacer();
    label(widget, moment(summary, stale), { size: 11 });
}

function medium(widget, summary, stale) {
    header(widget, summary, stale, { toggle: true });
    widget.addSpacer();
    label(widget, 'Saldo disponível');
    label(widget, money(summary, summary.available_balance), { size: 25, color: TEXT, medium: true });
    label(widget, dailyText(summary), { color: MINT });
    widget.addSpacer();
    const row = widget.addStack();
    metric(row, 'Fatura atual', money(summary, summary.current_invoices));
    row.addSpacer();
    metric(row, 'Patrimônio', money(summary, summary.financial_position));
}

function large(widget, summary, stale) {
    header(widget, summary, stale);
    widget.addSpacer();
    label(widget, 'Saldo disponível');
    label(widget, money(summary, summary.available_balance), { size: 32, color: TEXT, medium: true });
    label(widget, dailyText(summary), { size: 13, color: MINT });
    widget.addSpacer();
    const row = widget.addStack();
    metric(row, 'Fatura atual', money(summary, summary.current_invoices));
    row.addSpacer();
    metric(row, 'Patrimônio', money(summary, summary.financial_position));
    row.addSpacer();
    metric(row, 'Poupança', percent(summary.savings_rate));
    widget.addSpacer();
    if (summary.goal) {
        const goal = widget.addStack();
        label(goal, summary.goal.name);
        goal.addSpacer();
        label(goal, `${Math.floor(Number(summary.goal.progress))}%`, { color: TEXT, medium: true });
        widget.addSpacer(6);
        progressBar(widget, summary.goal.progress);
    } else {
        label(widget, 'Nenhuma meta em andamento');
    }
    widget.addSpacer();
    const actions = widget.addStack();
    action(actions, 'Nova despesa', 'plus', '/transactions/create');
    actions.addSpacer(8);
    action(actions, 'Abrir painel', 'square.grid.2x2', '/dashboard');
}

function message(widget, title, detail) {
    label(widget, 'ContaPro', { size: 13, color: TEXT, medium: true });
    widget.addSpacer();
    label(widget, title, { size: 15, color: TEXT, medium: true });
    const text = label(widget, detail);
    text.lineLimit = 3;
    widget.addSpacer();
}

function buildWidget(result, family) {
    const widget = new ListWidget();
    widget.backgroundColor = NAVY;
    widget.setPadding(16, 16, 16, 16);
    widget.refreshAfterDate = new Date(Date.now() + 30 * 60 * 1000);
    if (result.state === 'disconnected') {
        message(widget, 'Desconectado', 'Abra o script no Scriptable para conectar.');
        widget.url = URLScheme.forRunningScript();
    } else if (result.state === 'offline') {
        message(widget, 'Sem conexão', 'O resumo aparece quando o ContaPro responder.');
    } else {
        widget.url = `${BASE_URL}/dashboard`;
        const layouts = { small, medium, large, extraLarge: large };
        (layouts[family] ?? small)(widget, result.summary, result.stale);
    }
    return widget;
}

const toggleHidden = () => Keychain.set(HIDE_KEY, read(HIDE_KEY) === '1' ? '0' : '1');

async function menu() {
    const alert = new Alert();
    alert.title = 'ContaPro';
    const hidden = read(HIDE_KEY) === '1';
    alert.addAction('Ver widget grande');
    alert.addAction('Ver widget médio');
    alert.addAction('Ver widget pequeno');
    alert.addAction(hidden ? 'Mostrar valores' : 'Ocultar valores');
    alert.addCancelAction('Fechar');
    const choice = await alert.presentSheet();
    if (choice === -1) return;
    if (choice === 3) {
        toggleHidden();
        await notify(hidden ? 'Valores visíveis' : 'Valores ocultos', 'O widget muda na próxima atualização do iOS.');
        return;
    }
    const family = ['large', 'medium', 'small'][choice];
    const widget = buildWidget(await loadSummary(), family);
    if (family === 'large') await widget.presentLarge();
    else if (family === 'medium') await widget.presentMedium();
    else await widget.presentSmall();
}

if (config.runsInWidget) {
    Script.setWidget(buildWidget(await loadSummary(), config.widgetFamily));
} else if (read(TOKEN_KEY) || await pair()) {
    if (args.queryParameters.action === 'toggle') {
        toggleHidden();
        const widget = buildWidget(await loadSummary(), 'medium');
        Script.setWidget(widget);
        await widget.presentMedium();
    } else {
        await menu();
    }
}
Script.complete();
