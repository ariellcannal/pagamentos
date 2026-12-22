const modal = document.getElementById('modal-detalhes');
const fecharModal = document.getElementById('fechar-modal');
const modalTitulo = document.getElementById('modal-titulo');
const modalRequisicaoBruta = document.getElementById('modal-requisicao-bruta');
const modalRespostaBruta = document.getElementById('modal-resposta-bruta');
const modalRespostaLib = document.getElementById('modal-resposta-lib');
const formCriar = document.getElementById('form-criar');

document.querySelectorAll('[data-tabs]').forEach((tabsRoot) => {
  const botoes = tabsRoot.querySelectorAll('.tab-btn');
  const paineis = tabsRoot.querySelectorAll('.tab-panel');

  botoes.forEach((botao) => {
    botao.addEventListener('click', () => {
      const target = botao.getAttribute('data-tab-target');
      if (!target) {
        return;
      }

      botoes.forEach((item) => item.classList.remove('ativo'));
      paineis.forEach((painel) => painel.classList.remove('ativo'));

      botao.classList.add('ativo');
      const alvo = tabsRoot.querySelector('#' + target);
      if (alvo) {
        alvo.classList.add('ativo');
      }
    });
  });
});

async function copiarTexto(texto) {
  if (navigator.clipboard && navigator.clipboard.writeText) {
    await navigator.clipboard.writeText(texto);
    return;
  }

  const area = document.createElement('textarea');
  area.value = texto;
  area.setAttribute('readonly', 'true');
  area.style.position = 'fixed';
  area.style.left = '-9999px';
  document.body.appendChild(area);
  area.select();
  document.execCommand('copy');
  document.body.removeChild(area);
}

document.querySelectorAll('.btn-copiar-json').forEach((botao) => {
  botao.addEventListener('click', async () => {
    const target = botao.getAttribute('data-copy-target');
    const bloco = target ? document.getElementById(target) : null;
    const texto = bloco ? (bloco.textContent || '') : '';
    if (texto.trim() === '') {
      return;
    }

    try {
      await copiarTexto(texto);
      botao.classList.add('copiado');
      setTimeout(() => botao.classList.remove('copiado'), 1200);
    } catch (err) {
      console.error(err);
    }
  });
});

function abrirModal(botao) {
  const id = botao.getAttribute('data-id') || '';
  const requestRaw = botao.getAttribute('data-request-raw') || '';
  const responseRaw = botao.getAttribute('data-response-raw') || '';
  const lib = botao.getAttribute('data-lib') || '';

  modalTitulo.textContent = 'Detalhes da transacao #' + id;
  modalRequisicaoBruta.textContent = requestRaw || 'Sem requisicao bruta.';
  modalRespostaBruta.textContent = responseRaw || 'Sem resposta bruta.';
  modalRespostaLib.textContent = lib || 'Sem resposta da lib.';

  modal.classList.remove('oculto');
  modal.setAttribute('aria-hidden', 'false');
}

function fechar() {
  modal.classList.add('oculto');
  modal.setAttribute('aria-hidden', 'true');
}

document.querySelectorAll('.btn-detalhes').forEach((botao) => {
  botao.addEventListener('click', () => abrirModal(botao));
});

if (fecharModal) {
  fecharModal.addEventListener('click', fechar);
}

if (modal) {
  modal.addEventListener('click', (e) => {
    if (e.target === modal) {
      fechar();
    }
  });
}

function setSectionVisibility(section, visible) {
  section.classList.toggle('oculto-campo', !visible);

  section.querySelectorAll('input, select, textarea, button').forEach((field) => {
    if (field.type === 'hidden') {
      return;
    }

    if (field.matches('[data-payment-type], [data-recorrencia-forma]')) {
      field.disabled = false;
      return;
    }

    field.disabled = !visible;
  });
}

function recorrenciaUsaCartao(forma) {
  return forma === 'CREDIT_CARD' || forma === 'DEBIT_ACCOUNT' || forma === 'DEBIT_CARD';
}

function atualizarCamposCobranca() {
  if (!formCriar) {
    return;
  }

  const tipoField = formCriar.querySelector('[data-payment-type]');
  const recorrenciaFormaField = formCriar.querySelector('[data-recorrencia-forma]');
  const tipo = tipoField ? tipoField.value : 'pix';
  const recorrenciaForma = recorrenciaFormaField ? recorrenciaFormaField.value : 'CREDIT_CARD';

  formCriar.querySelectorAll('[data-visible-for]').forEach((section) => {
    const rawTypes = section.getAttribute('data-visible-for') || '';
    const tipos = rawTypes.split(/\s+/).filter(Boolean);
    let visible = tipos.includes(tipo);

    if (section.hasAttribute('data-recorrencia-card-section')) {
      visible = tipo !== 'recorrencia' ? visible : recorrenciaUsaCartao(recorrenciaForma);
    }

    setSectionVisibility(section, visible);
  });
}

if (formCriar) {
  const tipoField = formCriar.querySelector('[data-payment-type]');
  const recorrenciaFormaField = formCriar.querySelector('[data-recorrencia-forma]');

  if (tipoField) {
    tipoField.addEventListener('change', atualizarCamposCobranca);
  }

  if (recorrenciaFormaField) {
    recorrenciaFormaField.addEventListener('change', atualizarCamposCobranca);
  }

  atualizarCamposCobranca();
}
