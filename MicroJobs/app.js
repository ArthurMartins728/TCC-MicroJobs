/* SUMÁRIO do app.js — cada parte tem um título "// --- NOME ---" para você achar com Ctrl+F
    1. Comunicação Com A Api (Php + Mysql)
    2. Alternância De Tipo De Cadastro (Profissional / Empresa)
    3. Navegação Entre Telas / Abas Da Sidebar
    4. Autenticação E Modal
    5. Consulta Via Cep (Auto-Preenchimento Detalhado)
    6. Validação De Cpf / Cnpj (Dígitos Verificadores)
    7. Preenchimento Automático A Partir Do Cnpj
    8. Consulta Cnpj
    9. Máscaras De Entrada
   10. Preview De Imagem
   11. Renderização De Vagas
   12. Perfil
   13. Inicialização
   14. Página Pública De Vagas
   15. Denúncia
   16. Aviso De Cookies
*/

// --- COMUNICAÇÃO COM A API (PHP + MySQL) ---
const API = 'api';

async function chamarApi(caminho, opcoes = {}) {
  const resposta = await fetch(`${API}/${caminho}`, {
    credentials: 'same-origin',
    headers: opcoes.corpo && !(opcoes.corpo instanceof FormData) ? { 'Content-Type': 'application/json' } : {},
    method: opcoes.metodo || 'GET',
    body: !opcoes.corpo ? undefined : (opcoes.corpo instanceof FormData ? opcoes.corpo : JSON.stringify(opcoes.corpo))
  });

  let dados;
  try {
    dados = await resposta.json();
  } catch (e) {
    throw new Error('Resposta inválida do servidor. Verifique se o Apache/PHP está rodando.');
  }

  if (!resposta.ok || dados.ok === false) {
    const falha = new Error(dados.erro || 'Erro inesperado no servidor.');
    falha.dados = dados;
    throw falha;
  }
  return dados;
}

const dadosDoFormulario = (form) => Object.fromEntries(new FormData(form).entries());

function mostrarMensagem(id, texto, sucesso = false) {
  const el = document.getElementById(id);
  if (!el) {
    alert(texto);
    return;
  }
  el.textContent = texto;
  el.classList.remove('hidden');
  el.style.color = sucesso ? '#16a34a' : '#dc2626';
}

let perfilSelecionado = 'profissional';
let usuarioAtual = null;

// Funcao auxiliar para sanitizacao de HTML
function escapeHTML(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

const formatarData = (valor) => {
  if (!valor) return '';
  const data = new Date(String(valor).replace(' ', 'T'));
  return isNaN(data) ? '' : data.toLocaleDateString('pt-BR');
};

// --- ALTERNÂNCIA DE TIPO DE CADASTRO (PROFISSIONAL / EMPRESA) ---
function selectProfile(profile) {
  perfilSelecionado = profile;
  const isProf = profile === 'profissional';

  // Botões do topo na tela de Cadastro / Login
  document.getElementById('tabProfissional')?.classList.toggle('active', isProf);
  document.getElementById('tabEmpresa')?.classList.toggle('active', !isProf);

  document.getElementById('cpfInput')?.setCustomValidity('');
  document.getElementById('cnpjInput')?.setCustomValidity('');

  // Campos específicos de cada perfil
  document.getElementById('fieldsProfissional')?.classList.toggle('hidden', !isProf);
  document.getElementById('fieldsEmpresa')?.classList.toggle('hidden', isProf);

  // Só os campos do perfil selecionado devem ser validados/enviados
  alternarCamposObrigatorios('fieldsProfissional', isProf);
  alternarCamposObrigatorios('fieldsEmpresa', !isProf);

  // Texto do botão principal
  const btnCad = document.getElementById('btnCadastro');
  if (btnCad) {
    btnCad.innerText = `Criar conta de ${isProf ? 'Profissional' : 'Contratante'} ✓`;
  }
  const btnLogin = document.getElementById('btnLogin');
  if (btnLogin) {
    btnLogin.innerText = `Entrar como ${isProf ? 'Profissional' : 'Contratante'}`;
  }

  alternarTemCnpj();
}

function alternarTemCnpj() {
  const bloco = document.getElementById('blocoCnpj');
  if (!bloco) return;
  const tem = document.querySelector('input[name="tem_cnpj"]:checked')?.value !== '0';
  const ativo = perfilSelecionado === 'empresa' && tem;

  bloco.classList.toggle('hidden', !tem);
  bloco.querySelectorAll('input').forEach(el => { el.disabled = !ativo; });
  document.getElementById('cnpjInput')?.setCustomValidity('');

  const rotulo = document.getElementById('rotuloNome');
  if (rotulo) rotulo.textContent = tem ? 'Nome Fantasia' : 'Nome do negócio (ou seu nome)';
  const nome = document.getElementById('nomeFantasiaInput');
  if (nome) nome.placeholder = tem ? 'Ex: Nome Comercial' : 'Ex: Salão da Maria';
  const aviso = document.getElementById('avisoCnpj');
  if (aviso) {
    aviso.textContent = tem
      ? 'Com CNPJ ativo na Receita, suas vagas ganham o selo "CNPJ verificado".'
      : 'Suas vagas aparecem como "Pessoa física", sem o selo de CNPJ verificado.';
  }
}

function alternarCamposObrigatorios(containerId, ativo) {
  const container = document.getElementById(containerId);
  if (!container) return;
  container.querySelectorAll('input[name], textarea[name], select[name]').forEach(el => {
    el.disabled = !ativo;
    if (ativo) {
      if (el.dataset.obrigatorio === '1') el.required = true;
    } else if (el.required) {
      el.dataset.obrigatorio = '1';
      el.required = false;
    }
  });
}

// --- NAVEGAÇÃO ENTRE TELAS / ABAS DA SIDEBAR ---
function switchView(viewName, mapViews) {
  Object.keys(mapViews).forEach(key => {
    const isSelected = key === viewName;

    const viewEl = document.getElementById(mapViews[key].view);
    if (viewEl) {
      viewEl.classList.toggle('hidden', !isSelected);
    }

    const menuEl = document.getElementById(mapViews[key].menu);
    if (menuEl) {
      menuEl.classList.toggle('active', isSelected);
    }
  });
}

const switchProfView = (v) => {
  switchView(v, {
    vagas: { view: 'viewBuscarVagas', menu: 'menuBuscarVagas' },
    candidaturas: { view: 'viewCandidaturas', menu: 'menuMinhasCandidaturas' },
    perfil: { view: 'viewPerfilProf', menu: 'menuPerfilProf' }
  });
  if (v === 'candidaturas') carregarMinhasCandidaturas();
  if (v === 'vagas') filtrarVagasProfissional();
};

const switchEmpView = (v) => {
  switchView(v, {
    publicar: { view: 'viewPublicarVaga', menu: 'menuPublicarVaga' },
    vagas: { view: 'viewMinhasVagas', menu: 'menuMinhasVagas' },
    candidatos: { view: 'viewCandidatos', menu: 'menuCandidatos' },
    perfil: { view: 'viewPerfilEmp', menu: 'menuPerfilEmp' }
  });
  if (v === 'vagas') carregarVagasDaEmpresa();
  if (v === 'candidatos') carregarCandidatosDaEmpresa();
};

// --- AUTENTICAÇÃO E MODAL ---
function redirecionarParaLogin() { window.location.href = 'login.html'; }
function abrirModalLogout() { document.getElementById('modalLogout')?.classList.remove('hidden'); }
function fecharModalLogout() { document.getElementById('modalLogout')?.classList.add('hidden'); }

async function confirmarLogout() {
  try { await chamarApi('logout.php', { metodo: 'POST' }); } catch (e) { /* sessão já encerrada */ }
  window.location.href = 'index.html';
}

async function carregarSessao() {
  try {
    const { usuario } = await chamarApi('sessao.php');
    usuarioAtual = usuario;
  } catch (e) {
    usuarioAtual = null;
  }
  return usuarioAtual;
}

async function fazerLogin(e) {
  e.preventDefault();
  const form = e.target;
  const dados = dadosDoFormulario(form);
  dados.tipo = perfilSelecionado;

  try {
    const { usuario } = await chamarApi('login.php', { metodo: 'POST', corpo: dados });
    window.location.href = `dashboard-${usuario.tipo}.html`;
  } catch (erro) {
    if (erro.dados?.verificar) {
      window.location.href = 'verificar-email.html?email=' + encodeURIComponent(erro.dados.email);
      return;
    }
    mostrarMensagem('loginMensagem', erro.message);
  }
}

async function realizarCadastro(e) {
  e.preventDefault();
  const form = e.target;
  const dados = dadosDoFormulario(form);
  dados.tipo = perfilSelecionado;

  try {
    const resp = await chamarApi('cadastro.php', { metodo: 'POST', corpo: dados });
    if (resp.link_dev) sessionStorage.setItem('mvLinkDev', resp.link_dev);
    if (resp.email_enviado === false) sessionStorage.setItem('mvEmailErro', resp.email_erro || 'O e-mail de confirmação não pôde ser enviado. Use o botão de reenviar abaixo.');
    else sessionStorage.removeItem('mvEmailErro');
    window.location.href = 'verificar-email.html?email=' + encodeURIComponent(resp.email);
  } catch (erro) {
    mostrarMensagem('cadastroMensagem', erro.message);
  }
}

// --- CONSULTA VIA CEP (Auto-preenchimento detalhado) ---
async function consultarCEP() {
  const cepInput = document.getElementById('cepInput');
  const cep = cepInput?.value.replace(/\D/g, '');
  const status = document.getElementById('cepLoading');

  if (cep?.length !== 8 || !status) return;

  status.style.color = '#2563eb';
  status.innerText = '(Buscando endereço...)';

  try {
    const res = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
    if (!res.ok) throw new Error('Falha ao conectar no serviço CEP');

    const data = await res.json();
    if (data.erro) throw new Error('CEP não encontrado');

    const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
    setVal('ruaInput', data.logradouro);
    setVal('bairroInput', data.bairro);
    setVal('cidadeInput', data.localidade);
    setVal('ufInput', data.uf);

    status.style.color = '#16a34a';
    status.innerText = '✓ CEP encontrado';
  } catch (err) {
    status.style.color = '#dc2626';
    status.innerText = '❌ CEP inválido ou não encontrado';
  }
}

// --- VALIDAÇÃO DE CPF / CNPJ (dígitos verificadores) ---
function validarCPF(valor) {
  const n = valor.replace(/\D/g, '');
  if (n.length !== 11 || /^(\d)\1{10}$/.test(n)) return false;
  for (let t = 9; t < 11; t++) {
    let soma = 0;
    for (let i = 0; i < t; i++) soma += Number(n[i]) * (t + 1 - i);
    if (((soma * 10) % 11) % 10 !== Number(n[t])) return false;
  }
  return true;
}

// Aceita CNPJ numérico e alfanumérico (novo formato da Receita, a partir de julho/2026).
function validarCNPJ(valor) {
  const n = valor.replace(/[^0-9A-Za-z]/g, '').toUpperCase();
  if (!/^[0-9A-Z]{12}\d{2}$/.test(n) || /^(.)\1{13}$/.test(n)) return false;
  for (const t of [12, 13]) {
    const pesos = t === 12 ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2] : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    let soma = 0;
    for (let i = 0; i < t; i++) soma += (n.charCodeAt(i) - 48) * pesos[i];
    const resto = soma % 11;
    if ((resto < 2 ? 0 : 11 - resto) !== Number(n[t])) return false;
  }
  return true;
}

function verificarCPF() {
  const input = document.getElementById('cpfInput');
  const status = document.getElementById('cpfStatus');
  if (!input || !input.value.trim()) return;
  const ok = validarCPF(input.value);
  input.setCustomValidity(ok ? '' : 'CPF inválido');
  if (status) {
    status.style.color = ok ? '#16a34a' : '#dc2626';
    status.innerText = ok ? '✓ CPF válido' : '❌ CPF inválido';
  }
}

// --- PREENCHIMENTO AUTOMÁTICO A PARTIR DO CNPJ ---
function titulo(texto) {
  const pequenas = ['de', 'da', 'do', 'das', 'dos', 'e'];
  return String(texto || '').toLowerCase().split(/\s+/).filter(Boolean)
    .map((p, i) => (i > 0 && pequenas.includes(p)) ? p : p.charAt(0).toUpperCase() + p.slice(1))
    .join(' ');
}

function formatarTelefone(valor) {
  const n = String(valor || '').replace(/\D/g, '');
  if (n.length === 11) return n.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
  if (n.length === 10) return n.replace(/^(\d{2})(\d{4})(\d{4})$/, '($1) $2-$3');
  return '';
}

// Traduz a atividade principal (CNAE) para os mesmos segmentos usados nas vagas.
function segmentoPorCnae(cnae, descricao) {
  const codigo = String(cnae || '').padStart(7, '0');
  if (codigo.startsWith('9602')) return 'Beleza e Estética';
  const divisao = codigo.slice(0, 2);
  const mapa = [
    [['10', '11', '56'], 'Alimentação'],
    [['45', '46', '47'], 'Varejo e Vendas'],
    [['86', '87', '88'], 'Saúde'],
    [['62', '63'], 'Tecnologia'],
    [['49', '50', '51', '52', '53'], 'Logística e Transporte'],
    [['41', '42', '43'], 'Construção'],
    [['85'], 'Educação']
  ];
  const achado = mapa.find(([divisoes]) => divisoes.includes(divisao));
  return achado ? achado[1] : titulo(descricao);
}

// Preenche o que a Receita informa. Não sobrescreve o que a pessoa digitou; devolve quantos campos foram preenchidos.
function preencherDadosCnpj(d) {
  let preenchidos = 0;
  const auto = (id, valor) => {
    const el = document.getElementById(id);
    if (!el || !valor) return;
    if (el.value && el.dataset.auto !== '1') return;
    el.value = valor;
    el.dataset.auto = '1';
    el.addEventListener('input', () => { delete el.dataset.auto; }, { once: true });
    preenchidos++;
  };

  const semCpf = nome => String(nome || '').replace(/\s*\d{11}$/, '').trim(); // MEI: a razão social termina com o CPF
  const rua = titulo([d.descricao_tipo_de_logradouro, d.logradouro].filter(Boolean).join(' '));
  const numero = [d.numero, titulo(d.complemento)].filter(Boolean).join(', ');
  const cep = String(d.cep || '').replace(/\D/g, '').replace(/^(\d{5})(\d{3})$/, '$1-$2');

  auto('razaoSocialInput', d.razao_social);
  auto('nomeFantasiaInput', titulo(d.nome_fantasia || semCpf(d.razao_social)));
  auto('segmentoInput', segmentoPorCnae(d.cnae_fiscal, d.cnae_fiscal_descricao));
  auto('telefoneInput', formatarTelefone(d.ddd_telefone_1));
  auto('cepInput', cep);
  auto('ruaInput', rua);
  auto('numeroInput', numero);
  auto('bairroInput', titulo(d.bairro));
  auto('cidadeInput', titulo(d.municipio));
  auto('ufInput', d.uf);
  return preenchidos;
}

// --- CONSULTA CNPJ ---
async function consultarCNPJ() {
  const input = document.getElementById('cnpjInput');
  const status = document.getElementById('cnpjLoading');
  const valor = input?.value.trim() || '';
  if (!input || input.readOnly || !valor) return;

  const marcar = (cor, texto) => { if (status) { status.style.color = cor; status.innerText = texto; } };

  if (!validarCNPJ(valor)) {
    input.setCustomValidity('CNPJ inválido');
    marcar('#dc2626', '❌ CNPJ inválido');
    return;
  }
  input.setCustomValidity('');

  // CNPJ alfanumérico: a consulta pública pode ainda não suportar, então só confirmamos os dígitos.
  const soNumeros = valor.replace(/[.\/-]/g, '');
  if (!/^\d{14}$/.test(soNumeros)) {
    marcar('#16a34a', '✓ CNPJ válido');
    return;
  }

  marcar('#2563eb', '(Consultando CNPJ...)');
  try {
    const res = await fetch(`https://brasilapi.com.br/api/cnpj/v1/${soNumeros}`);
    if (!res.ok) throw new Error('CNPJ não localizado');
    const data = await res.json();

    const preenchidos = preencherDadosCnpj(data);
    const situacao = String(data.descricao_situacao_cadastral || '').toUpperCase();
    if (situacao && situacao !== 'ATIVA') {
      marcar('#d97706', `⚠ CNPJ ${situacao.toLowerCase()} na Receita (não será aceito)`);
    } else {
      marcar('#16a34a', preenchidos ? `✓ CNPJ localizado — ${preenchidos} campos preenchidos. Confira os dados.` : '✓ CNPJ válido e localizado');
    }
  } catch (err) {
    marcar('#d97706', '⚠ CNPJ válido, mas não localizado na Receita');
  }
}

// --- MÁSCARAS DE ENTRADA ---
// Dinheiro: o usuário digita só números e o campo vira "R$ 1.800,00" automaticamente (qualquer campo com data-dinheiro).
const formatarDinheiro = (centavos) =>
  'R$ ' + (centavos / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const centavosDoCampo = (id) => parseInt((document.getElementById(id)?.value || '').replace(/\D/g, '') || '0', 10);

function aplicarMascaras() {
  document.querySelectorAll('[data-dinheiro]').forEach((campo) => {
    campo.addEventListener('input', () => {
      const digitos = campo.value.replace(/\D/g, '').slice(0, 9).replace(/^0+/, '');
      campo.value = digitos ? formatarDinheiro(parseInt(digitos, 10)) : '';
    });
  });

  document.getElementById('cepInput')?.addEventListener('input', (e) => {
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2');
  });

  const cpf = document.getElementById('cpfInput');
  cpf?.addEventListener('input', (e) => {
    e.target.setCustomValidity('');
    document.getElementById('cpfStatus')?.replaceChildren();
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 11)
      .replace(/^(\d{3})(\d)/, '$1.$2')
      .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
      .replace(/\.(\d{3})(\d)/, '.$1-$2');
  });
  cpf?.addEventListener('blur', verificarCPF);

  document.getElementById('cnpjInput')?.addEventListener('input', (e) => {
    e.target.setCustomValidity('');
    e.target.value = e.target.value.toUpperCase().replace(/[^0-9A-Z]/g, '').slice(0, 14)
      .replace(/^([0-9A-Z]{2})([0-9A-Z])/, '$1.$2')
      .replace(/^([0-9A-Z]{2})\.([0-9A-Z]{3})([0-9A-Z])/, '$1.$2.$3')
      .replace(/\.([0-9A-Z]{3})([0-9A-Z])/, '.$1/$2')
      .replace(/([0-9A-Z]{4})([0-9A-Z])/, '$1-$2');
  });
}

// --- RENDERIZAÇÃO DE VAGAS ---
function criarCardHTML(vaga, tipo) {
  const tituloEsc = escapeHTML(vaga.titulo);
  const empresaEsc = escapeHTML(vaga.nome_fantasia);
  const localEsc = escapeHTML(vaga.localizacao);
  const modalidadeEsc = escapeHTML(vaga.modalidade);
  const contratoEsc = escapeHTML(vaga.tipo_contrato || 'CLT');
  const hoje = new Date().toLocaleDateString('sv-SE');
  let prazoChip = '';
  if (vaga.prazo_inscricao) {
    const [, mes, dia] = vaga.prazo_inscricao.split('-');
    prazoChip = `<span>⏰ ${vaga.prazo_inscricao < hoje ? 'Prazo encerrado' : 'Até ' + dia + '/' + mes}</span>`;
  }
  const zap = String(vaga.whatsapp || '').replace(/\D/g, '');
  const wa = zap
    ? `<a class="btn-outline" target="_blank" rel="noopener" href="https://wa.me/${zap.length <= 11 ? '55' + zap : zap}?text=${encodeURIComponent('Olá! Vi a vaga de ' + vaga.titulo + ' no MicroJobs.')}">WhatsApp</a>`
    : '';
  const selo = Number(vaga.cnpj_verificado) === 1
    ? ' <span class="selo-verificado" title="CNPJ ativo na Receita Federal">✓ CNPJ verificado</span>'
    : '';
  const pessoaFisica = Number(vaga.tem_cnpj) === 0 ? '<span>👤 Pessoa física</span>' : '';
  const salarioEsc = escapeHTML(vaga.faixa_salarial || 'A combinar');
  const dataEsc = escapeHTML(formatarData(vaga.data_publicacao));
  const inicialEsc = escapeHTML(String(vaga.nome_fantasia || vaga.titulo).substring(0, 2).toUpperCase());

  const botoes = {
    home: `<a href="vagas.html?id=${Number(vaga.id)}" class="btn-primary">Ver vaga</a>`,
    publica: usuarioAtual ? '' : '<button class="btn-primary" onclick="redirecionarParaLogin()">Entrar para se candidatar</button>',
    prof: `<div class="job-actions">${wa}${vaga.ja_candidatado
      ? '<button class="btn-outline" disabled>Candidatura enviada ✓</button>'
      : `<button class="btn-primary" onclick="candidatarSe(${Number(vaga.id)})">Candidatar-se</button>`}</div>`,
    empresa: `<button class="btn-danger" onclick="removerVaga(${Number(vaga.id)})">Excluir Vaga</button>`
  };

  const candidatos = tipo === 'empresa'
    ? `<span>👥 ${Number(vaga.total_candidatos || 0)} candidato(s)</span>`
    : '';

  const idVaga = Number(vaga.id);
  const linkVaga = new URL('vagas.html?id=' + idVaga, location.href).href;
  const txtShare = encodeURIComponent(`Vaga de ${vaga.titulo} em ${vaga.localizacao} no MicroJobs: ${linkVaga}`);
  const extras = tipo === 'empresa' ? '' : `
        <p class="aviso-golpe">⚠ Nunca pague para conseguir um emprego. Desconfie de quem pede depósito ou taxa.</p>
        <p class="job-extra"><a href="https://wa.me/?text=${txtShare}" target="_blank" rel="noopener">Compartilhar no WhatsApp</a>${tipo === 'prof' ? ` · <a href="#" onclick="denunciarVaga(${idVaga}); return false;">Denunciar vaga</a>` : ''}</p>`;
  const statusChip = tipo === 'empresa' && vaga.status && vaga.status !== 'Aberta' ? `<span>⛔ ${escapeHTML(vaga.status)}</span>` : '';
  const linha = (rotulo, valor) => valor ? `<p><b>${rotulo}:</b> ${escapeHTML(valor)}</p>` : '';
  const detalhes = tipo === 'home' ? '' : `
      <details class="job-details">
        <summary>Ver detalhes</summary>
        ${linha('Área', vaga.categoria)}${linha('Endereço', vaga.endereco)}${linha('Jornada', vaga.jornada)}
        ${Number(vaga.quantidade) > 1 ? linha('Vagas disponíveis', String(vaga.quantidade)) : ''}
        ${linha('Atividades', vaga.descricao)}${linha('Requisitos', vaga.requisitos)}${linha('Benefícios', vaga.beneficios)}${extras}
      </details>`;

  return `
    <div class="job-card">
      <div class="job-header">
        <div class="company-logo">${inicialEsc}</div>
        <div><h3>${tituloEsc}</h3><p>${empresaEsc}${selo}</p></div>
      </div>
      <div class="job-tags">
        <span>📍 ${localEsc}</span><span>💼 ${contratoEsc}</span><span>🏢 ${modalidadeEsc}</span>${pessoaFisica}${prazoChip}${candidatos}${statusChip}
      </div>${detalhes}
      <div class="job-footer">
        <div><strong>${salarioEsc}</strong><small>Publicada em ${dataEsc}</small></div>
        ${botoes[tipo]}
      </div>
    </div>`;
}

function estadoVazio(icone, titulo, texto = '') {
  return `
    <div class="empty-state">
      <span>${icone}</span>
      <h3>${escapeHTML(titulo)}</h3>
      ${texto ? `<p>${escapeHTML(texto)}</p>` : ''}
    </div>`;
}

async function renderizarVagas(containerId, tipo, filtroCargo = '', filtroLocal = '') {
  const container = document.getElementById(containerId);
  if (!container) return;

  let vagas = [];
  try {
    const params = new URLSearchParams({ cargo: filtroCargo, local: filtroLocal });
    const dados = await chamarApi(`vagas.php?${params}`);
    vagas = dados.vagas;
  } catch (erro) {
    container.innerHTML = estadoVazio('⚠️', 'Não foi possível carregar as vagas', erro.message);
    return;
  }

  if (!vagas.length) {
    container.innerHTML = estadoVazio('📭', 'Nenhuma vaga cadastrada até o momento', 'As vagas cadastradas aparecerão aqui.');
    return;
  }

  const lista = tipo === 'home' ? vagas.slice(0, 6) : vagas;
  container.innerHTML = lista.map(v => criarCardHTML(v, tipo)).join('');
}

async function carregarVagasDaEmpresa() {
  const container = document.getElementById('empresaJobsList');
  if (!container) return;

  try {
    const { vagas } = await chamarApi('vagas.php?minhas=1');
    container.innerHTML = vagas.length
      ? vagas.map(v => criarCardHTML(v, 'empresa')).join('')
      : estadoVazio('📭', 'Nenhuma vaga publicada', 'Publique sua primeira vaga na aba ao lado.');
  } catch (erro) {
    container.innerHTML = estadoVazio('⚠️', 'Não foi possível carregar suas vagas', erro.message);
  }
}

let candidatosEmpresa = [];

function cardCandidato(c) {
  return `
    <div class="job-card">
      <div class="job-header">
        <div class="company-logo">${escapeHTML(c.nome_completo.substring(0, 2).toUpperCase())}</div>
        <div><h3>${escapeHTML(c.nome_completo)}</h3><p>${escapeHTML(c.area_atuacao)}</p></div>
      </div>
      <div class="job-tags">
        <span>📍 ${escapeHTML(c.cidade)}/${escapeHTML(c.uf)}</span>
        ${c.escolaridade ? `<span>🎓 ${escapeHTML(c.escolaridade)}</span>` : ''}
      </div>
      <div class="job-footer">
        <div>${chipStatus(c.status, true)}<small>Inscrito em ${escapeHTML(formatarData(c.data_candidatura))}</small></div>
        <button class="btn-primary" onclick="verPerfilCandidato(${Number(c.id)})">Ver perfil</button>
      </div>
    </div>`;
}

// Nome da vaga; se duas vagas têm o mesmo título, acrescenta o número para diferenciar.
function rotuloVaga(id, titulo, titulosRepetidos) {
  return titulosRepetidos.has(titulo) ? `${titulo} (nº ${id})` : titulo;
}

function titulosRepetidosDosCandidatos() {
  const porTitulo = new Map();
  candidatosEmpresa.forEach(c => {
    const ids = porTitulo.get(c.titulo) || new Set();
    ids.add(Number(c.vaga_id));
    porTitulo.set(c.titulo, ids);
  });
  return new Set([...porTitulo.entries()].filter(([, ids]) => ids.size > 1).map(([titulo]) => titulo));
}

function montarFiltroDeVagas() {
  const sel = document.getElementById('filtroVagaCandidatos');
  if (!sel) return;
  const atual = sel.value;
  const repetidos = titulosRepetidosDosCandidatos();
  const vagas = new Map();
  candidatosEmpresa.forEach(c => {
    const id = Number(c.vaga_id);
    const v = vagas.get(id) || { titulo: c.titulo, total: 0 };
    v.total++;
    vagas.set(id, v);
  });
  sel.innerHTML = '<option value="">Todas as vagas</option>' + [...vagas.entries()].map(([id, v]) =>
    `<option value="${id}">${escapeHTML(rotuloVaga(id, v.titulo, repetidos))} — ${v.total}</option>`).join('');
  sel.value = vagas.has(Number(atual)) ? atual : '';
}

function renderizarCandidatos() {
  const container = document.getElementById('empCandidatosList');
  if (!container) return;
  const vagaSel = document.getElementById('filtroVagaCandidatos')?.value || '';
  const statusSel = document.getElementById('filtroStatusCandidatos')?.value || '';

  if (!candidatosEmpresa.length) {
    container.innerHTML = estadoVazio('👥', 'Nenhum candidato inscrito até o momento');
    return;
  }
  const lista = candidatosEmpresa.filter(c =>
    (!vagaSel || String(c.vaga_id) === vagaSel) && (!statusSel || c.status === statusSel));
  if (!lista.length) {
    container.innerHTML = estadoVazio('🔎', 'Nenhum candidato com esse filtro', 'Troque a vaga ou o andamento.');
    return;
  }

  // Agrupa por vaga, mantendo a ordem em que aparecem (mais recentes primeiro).
  const repetidos = titulosRepetidosDosCandidatos();
  const grupos = new Map();
  lista.forEach(c => {
    const id = Number(c.vaga_id);
    if (!grupos.has(id)) grupos.set(id, { titulo: c.titulo, itens: [] });
    grupos.get(id).itens.push(c);
  });
  container.innerHTML = [...grupos.entries()].map(([id, g]) => `
    <section style="margin-bottom:28px;">
      <h3 style="margin-bottom:12px;">📌 ${escapeHTML(rotuloVaga(id, g.titulo, repetidos))}
        <small style="color:var(--ink-3);font-weight:600;">· ${g.itens.length} candidato${g.itens.length === 1 ? '' : 's'}</small></h3>
      <div class="jobs-grid">${g.itens.map(cardCandidato).join('')}</div>
    </section>`).join('');
}

async function carregarCandidatosDaEmpresa() {
  const container = document.getElementById('empCandidatosList');
  if (!container) return;

  try {
    const { candidatos } = await chamarApi('candidaturas.php');
    candidatosEmpresa = candidatos;
    montarFiltroDeVagas();
    renderizarCandidatos();
  } catch (erro) {
    container.innerHTML = estadoVazio('⚠️', 'Não foi possível carregar os candidatos', erro.message);
  }
}

async function carregarMinhasCandidaturas() {
  const container = document.getElementById('profCandidaturasList');
  if (!container) return;

  try {
    const { candidaturas } = await chamarApi('candidaturas.php');
    container.innerHTML = candidaturas.length
      ? candidaturas.map(c => `
        <div class="job-card">
          <div class="job-header">
            <div class="company-logo">${escapeHTML(String(c.nome_fantasia).substring(0, 2).toUpperCase())}</div>
            <div><h3>${escapeHTML(c.titulo)}</h3><p>${escapeHTML(c.nome_fantasia)}</p></div>
          </div>
          <div class="job-tags">
            <span>📍 ${escapeHTML(c.localizacao)}</span>
            <span>🏢 ${escapeHTML(c.modalidade)}</span>
            <span>💰 ${escapeHTML(c.faixa_salarial || 'A combinar')}</span>
          </div>
          <div class="job-footer">
            <div>
              ${chipStatus(c.status)}
              <small>${escapeHTML((ANDAMENTO[c.status] || [])[1] || '')}</small>
              <small>Enviada em ${escapeHTML(formatarData(c.data_candidatura))}</small>
            </div>
          </div>
        </div>`).join('')
      : estadoVazio('📌', 'Nenhuma candidatura registrada', 'Você ainda não se candidatou a nenhuma vaga.');
  } catch (erro) {
    container.innerHTML = estadoVazio('⚠️', 'Não foi possível carregar suas candidaturas', erro.message);
  }
}

function candidatarSe(vagaId) {
  const modal = criarModal(`
    <h3>Enviar candidatura</h3>
    <div class="aviso-privacidade">🔒 <b>Seus dados:</b> o contratante poderá ver seu nome, cidade, perfil e currículo (se você enviou).
      Seu <b>telefone e e-mail</b> só aparecem depois que ele abrir o seu perfil.
      Veja a <a href="privacidade.html" target="_blank">Política de Privacidade</a>.</div>
    <div class="form-group">
      <label>Mensagem para o contratante (opcional)</label>
      <textarea id="candMensagem" rows="3" maxlength="300" placeholder="Ex: Tenho experiência e posso começar logo."></textarea>
    </div>
    <div class="modal-actions">
      <button class="btn-outline" data-fechar>Cancelar</button>
      <button class="btn-primary" id="candEnviar">Concordo e enviar</button>
    </div>`);

  modal.querySelector('#candEnviar').onclick = async () => {
    try {
      await chamarApi('candidaturas.php', { metodo: 'POST', corpo: {
        vaga_id: vagaId,
        mensagem: modal.querySelector('#candMensagem').value,
        aceite: true
      } });
      modal.remove();
      alert('Candidatura enviada! Acompanhe o andamento em "Minhas candidaturas".');
      if (typeof filtrarVagasProfissional === 'function' && document.getElementById('profJobsList')) filtrarVagasProfissional();
      else if (document.getElementById('publicJobsList')) buscarVagasPublicas();
    } catch (erro) {
      alert(erro.message);
    }
  };
}

document.addEventListener('DOMContentLoaded', () => {
  const prazo = document.getElementById('vagaPrazo');
  if (prazo) prazo.min = new Date().toLocaleDateString('sv-SE');
});

function alternarEnderecoVaga() {
  const remoto = document.getElementById('vagaModalidade').value === 'Remoto';
  document.getElementById('blocoEnderecoVaga').classList.toggle('hidden', remoto);
  ['vagaCidade', 'vagaUf'].forEach(id => { document.getElementById(id).required = !remoto; });
}

async function buscarCepVaga() {
  const cep = document.getElementById('vagaCep').value.replace(/\D/g, '');
  const status = document.getElementById('vagaCepStatus');
  if (cep.length !== 8) return;
  status.textContent = '(buscando...)';
  try {
    const res = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
    const d = await res.json();
    if (!res.ok || d.erro) throw new Error();
    document.getElementById('vagaRua').value = d.logradouro || '';
    document.getElementById('vagaBairro').value = d.bairro || '';
    document.getElementById('vagaCidade').value = d.localidade || '';
    document.getElementById('vagaUf').value = d.uf || '';
    status.textContent = '✓ encontrado';
  } catch {
    status.textContent = '❌ CEP não encontrado';
  }
}

// Junta "de" e "até" em um texto: "R$ 1.800,00 a R$ 2.200,00". Sem valores = "" (o servidor grava "A combinar").
// Retorna null se os valores forem inconsistentes.
function montarFaixaSalarial() {
  const de = centavosDoCampo('vagaSalarioDe');
  const ate = centavosDoCampo('vagaSalarioAte');
  if (de && ate && ate < de) {
    alert('O salário "até" não pode ser menor que o salário "de".');
    return null;
  }
  if (de && ate) return de === ate ? formatarDinheiro(de) : `${formatarDinheiro(de)} a ${formatarDinheiro(ate)}`;
  if (de) return formatarDinheiro(de);
  if (ate) return `Até ${formatarDinheiro(ate)}`;
  return '';
}

async function publicarNovaVaga(e) {
  e.preventDefault();
  const v = id => document.getElementById(id).value.trim();
  const modalidade = v('vagaModalidade');
  const remoto = modalidade === 'Remoto';
  const rua = v('vagaNumero') ? `${v('vagaRua')}, ${v('vagaNumero')}` : v('vagaRua');

  const vaga = {
    titulo: v('vagaTitulo'),
    categoria: v('vagaCategoria'),
    tipo_contrato: v('vagaContrato'),
    modalidade,
    quantidade: v('vagaQuantidade') || 1,
    faixa_salarial: montarFaixaSalarial(),
    jornada: v('vagaJornada'),
    cep: remoto ? '' : v('vagaCep'),
    endereco: remoto ? '' : [rua, v('vagaBairro')].filter(Boolean).join(' - '),
    localizacao: remoto ? 'Remoto' : `${v('vagaCidade')}, ${v('vagaUf').toUpperCase()}`,
    descricao: v('vagaDescricao'),
    requisitos: v('vagaRequisitos'),
    beneficios: v('vagaBeneficios'),
    prazo_inscricao: v('vagaPrazo'),
    whatsapp: v('vagaWhatsapp').replace(/\D/g, '')
  };

  if (vaga.faixa_salarial === null) return; // o aviso já foi mostrado

  if (vaga.whatsapp && !/^\d{10,13}$/.test(vaga.whatsapp)) {
    alert('WhatsApp inválido. Informe o DDD e o número.');
    return;
  }

  try {
    await chamarApi('vagas.php', { metodo: 'POST', corpo: vaga });
  } catch (erro) {
    alert(erro.message);
    return;
  }

  alert('Vaga publicada com sucesso no MicroJobs!');
  e.target.reset();
  alternarEnderecoVaga();
  switchEmpView('vagas');
}

async function removerVaga(id) {
  if (!confirm('Tem certeza que deseja excluir esta vaga?')) return;

  try {
    await chamarApi(`vagas.php?id=${id}`, { metodo: 'DELETE' });
    carregarVagasDaEmpresa();
  } catch (erro) {
    alert(erro.message);
  }
}

function filtrarVagasProfissional() {
  const cargo = document.getElementById('profSearchCargo')?.value || '';
  const local = document.getElementById('profSearchLocal')?.value || '';
  renderizarVagas('profJobsList', 'prof', cargo, local);
}

function filtrarVagasHome() {
  const cargo = document.getElementById('homeSearchCargo')?.value || '';
  const local = document.getElementById('homeSearchLocal')?.value || '';
  renderizarVagas('homeJobsList', 'home', cargo, local);
}

// --- PERFIL ---
function preencherFormularioPerfil(usuario) {
  const form = document.getElementById('formPerfilProfissional') || document.getElementById('formPerfilEmpresa');
  if (!form || !usuario) return;

  Object.entries(usuario.detalhes || {}).forEach(([chave, valor]) => {
    const campo = form.elements.namedItem(chave);
    if (campo) campo.value = valor ?? '';
  });

  const email = document.getElementById('emailInput');
  if (email) email.value = usuario.email;
  if (usuario.tipo === 'profissional') atualizarStatusCurriculo(Number(usuario.detalhes?.tem_curriculo) === 1);

  // Contratante sem CNPJ: esconde CNPJ e razão social (e não os envia).
  const semCnpj = Number(usuario.detalhes?.tem_cnpj) === 0;
  const bloco = document.getElementById('blocoCnpjPerfil');
  if (bloco) {
    bloco.classList.toggle('hidden', semCnpj);
    bloco.querySelectorAll('input').forEach(el => { el.disabled = semCnpj; });
  }
}

async function salvarPerfil(e) {
  e.preventDefault();
  try {
    const { usuario } = await chamarApi('perfil.php', { metodo: 'POST', corpo: dadosDoFormulario(e.target) });
    usuarioAtual = usuario;
    atualizarBadgeUsuario(usuario);
    mostrarMensagem('perfilMensagem', 'Perfil atualizado com sucesso!', true);
  } catch (erro) {
    mostrarMensagem('perfilMensagem', erro.message);
  }
}

function atualizarBadgeUsuario(usuario) {
  const badge = document.getElementById('profNomeBadge') || document.getElementById('empNomeBadge');
  if (badge && usuario?.nome) badge.textContent = usuario.nome;
}

// --- INICIALIZAÇÃO ---
document.addEventListener('DOMContentLoaded', async () => {
  aplicarMascaras();
  const perfilPedido = new URLSearchParams(location.search).get('perfil');
  if (perfilPedido === 'empresa' || perfilPedido === 'profissional') perfilSelecionado = perfilPedido;
  selectProfile(perfilSelecionado);

  const pagina = window.location.pathname.split('/').pop() || 'index.html';
  const usuario = await carregarSessao();

  if (pagina.startsWith('dashboard-')) {
    const tipoEsperado = pagina.includes('empresa') ? 'empresa' : 'profissional';
    if (!usuario) {
      window.location.href = 'login.html';
      return;
    }
    if (usuario.tipo !== tipoEsperado) {
      window.location.href = `dashboard-${usuario.tipo}.html`;
      return;
    }

    atualizarBadgeUsuario(usuario);
    preencherFormularioPerfil(usuario);

    if (tipoEsperado === 'empresa') {
      carregarVagasDaEmpresa();
    } else {
      filtrarVagasProfissional();
    }
    return;
  }

  if (pagina === 'index.html' || pagina === '') {
    filtrarVagasHome();
    atualizarNavbarPublica(usuario);
  }

  if (pagina === 'vagas.html') {
    atualizarNavbarPublica(usuario);
    iniciarPaginaVagas();
  }
});


// --- PÁGINA PÚBLICA DE VAGAS ---
function atualizarNavbarPublica(usuario) {
  const badge = document.getElementById('userBadge');
  const botao = document.getElementById('btnLoginSair');
  if (!badge || !botao) return;
  badge.textContent = usuario ? (usuario.tipo === 'empresa' ? 'Perfil Contratante' : 'Perfil Profissional') : '';
  botao.textContent = usuario ? 'Meu painel' : 'Entrar';
  botao.href = usuario ? `dashboard-${usuario.tipo}.html` : 'login.html';
}

function iniciarPaginaVagas() {
  const p = new URLSearchParams(location.search);
  document.getElementById('buscaCargo').value = p.get('cargo') || '';
  document.getElementById('buscaLocal').value = p.get('local') || '';
  document.getElementById('buscaCategoria').value = p.get('categoria') || '';
  buscarVagasPublicas();
}

async function buscarVagasPublicas() {
  const container = document.getElementById('publicJobsList');
  const resumo = document.getElementById('vagasResumo');
  const params = new URLSearchParams();
  [['cargo', 'buscaCargo'], ['local', 'buscaLocal'], ['categoria', 'buscaCategoria']].forEach(([chave, id]) => {
    const valor = document.getElementById(id).value.trim();
    if (valor) params.set(chave, valor);
  });
  const idVaga = new URLSearchParams(location.search).get('id');
  if (idVaga) params.set('id', idVaga);

  try {
    const { vagas } = await chamarApi(`vagas.php?${params}`);
    const tipo = usuarioAtual?.tipo === 'profissional' ? 'prof' : 'publica';
    resumo.textContent = vagas.length === 1 ? '1 vaga encontrada' : `${vagas.length} vagas encontradas`;
    container.innerHTML = vagas.length
      ? vagas.map(v => criarCardHTML(v, tipo)).join('')
      : estadoVazio('🔎', 'Nenhuma vaga encontrada', 'Tente outros filtros ou volte mais tarde.');
    if (idVaga && vagas.length === 1) container.querySelector('details')?.setAttribute('open', '');
  } catch (erro) {
    resumo.textContent = '';
    container.innerHTML = estadoVazio('⚠️', 'Não foi possível carregar as vagas', erro.message);
  }
}

// --- DENÚNCIA ---
function denunciarVaga(vagaId) {
  const motivos = ['Pede pagamento ou taxa', 'Golpe ou fraude', 'Vaga falsa ou enganosa', 'Conteúdo ofensivo', 'Outro'];
  const overlay = document.createElement('div');
  overlay.className = 'modal-overlay';
  overlay.innerHTML = `
    <div class="modal-card" style="text-align:left">
      <h3>Denunciar vaga</h3>
      <div class="form-group"><label>Motivo</label><select id="denMotivo">${motivos.map(m => `<option>${m}</option>`).join('')}</select></div>
      <div class="form-group"><label>Detalhes (opcional)</label><textarea id="denDescricao" rows="3" maxlength="500"></textarea></div>
      <div class="modal-actions"><button class="btn-outline" id="denCancelar">Cancelar</button><button class="btn-danger" id="denEnviar">Enviar denúncia</button></div>
    </div>`;
  document.body.appendChild(overlay);
  overlay.querySelector('#denCancelar').onclick = () => overlay.remove();
  overlay.querySelector('#denEnviar').onclick = async () => {
    try {
      await chamarApi('denuncias.php', { metodo: 'POST', corpo: {
        vaga_id: vagaId,
        motivo: overlay.querySelector('#denMotivo').value,
        descricao: overlay.querySelector('#denDescricao').value
      } });
      overlay.remove();
      alert('Denúncia enviada. Obrigado por ajudar a manter o MicroJobs seguro.');
    } catch (erro) {
      alert(erro.message);
    }
  };
}

// --- AVISO DE COOKIES ---
document.addEventListener('DOMContentLoaded', () => {
  try { if (localStorage.getItem('mvCookies')) return; } catch { return; }
  const aviso = document.createElement('div');
  aviso.className = 'aviso-cookies';
  aviso.innerHTML = 'Usamos apenas o cookie essencial de sessão para manter você conectado. <a href="privacidade.html">Saiba mais</a> <button class="btn-primary">Entendi</button>';
  aviso.querySelector('button').onclick = () => {
    try { localStorage.setItem('mvCookies', '1'); } catch {}
    aviso.remove();
  };
  document.body.appendChild(aviso);
});

// --- CONTRATAÇÃO: ANDAMENTO, PERFIL DO CANDIDATO E CURRÍCULO ---
const ANDAMENTO = {
  'Enviada': ['Enviada', 'Aguardando o contratante ver a sua candidatura.'],
  'Vista': ['Vista pelo contratante', 'Ele já abriu o seu perfil. Fique de olho no WhatsApp.'],
  'Em análise': ['Em análise', 'O contratante está avaliando os candidatos.'],
  'Entrevista': ['Chamado para conversar 🎉', 'Ele quer falar com você! Responda o WhatsApp e atenda o telefone.'],
  'Contratado': ['Contratado(a) 🎉', 'Parabéns! Você foi escolhido(a) para a vaga.'],
  'Não selecionado': ['Não selecionado(a)', 'Desta vez ele seguiu com outro candidato. Continue tentando!']
};

function chipStatus(status, visaoContratante = false) {
  const rotulo = visaoContratante && status === 'Enviada' ? 'Nova' : (ANDAMENTO[status] || [status])[0];
  const classe = String(status).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, '-');
  return `<span class="chip-status st-${classe}">${escapeHTML(rotulo)}</span>`;
}

function criarModal(html) {
  const overlay = document.createElement('div');
  overlay.className = 'modal-overlay';
  overlay.innerHTML = `<div class="modal-card modal-perfil">${html}</div>`;
  overlay.addEventListener('click', (e) => {
    if (e.target === overlay || e.target.closest('[data-fechar]')) overlay.remove();
  });
  document.body.appendChild(overlay);
  return overlay;
}

async function verPerfilCandidato(id) {
  let c;
  try {
    ({ candidato: c } = await chamarApi('candidaturas.php', { metodo: 'POST', corpo: { acao: 'ver', id } }));
  } catch (erro) {
    alert(erro.message);
    return;
  }
  carregarCandidatosDaEmpresa(); // a lista passa a mostrar "Vista"

  const fone = String(c.telefone || '').replace(/\D/g, '');
  const foneIntl = fone.length <= 11 ? '55' + fone : fone;
  const saudacao = usuarioAtual?.nome ? `Aqui é da ${usuarioAtual.nome}. ` : '';
  const texto = `Olá, ${c.nome_completo.split(' ')[0]}! ${saudacao}Vi a sua candidatura para a vaga de ${c.titulo} no MicroJobs e gostaria de conversar. Podemos falar?`;
  const linha = (rotulo, valor) => valor ? `<p class="perfil-linha"><b>${rotulo}</b><br>${escapeHTML(valor)}</p>` : '';

  const modal = criarModal(`
    <h3>${escapeHTML(c.nome_completo)}</h3>
    <p class="subtitle">${escapeHTML(c.area_atuacao)} · ${escapeHTML(c.cidade)}/${escapeHTML(c.uf)} · vaga: ${escapeHTML(c.titulo)}</p>
    <div class="perfil-contato">
      ${fone ? `<a class="btn-primary" target="_blank" rel="noopener" href="https://wa.me/${foneIntl}?text=${encodeURIComponent(texto)}">Chamar no WhatsApp</a>` : ''}
    </div>
    <p class="subtitle">📞 ${escapeHTML(c.telefone)} · ✉️ ${escapeHTML(c.email)}</p>
    ${linha('Mensagem para esta vaga', c.mensagem)}
    ${linha('Resumo', c.resumo)}
    ${linha('Escolaridade', c.escolaridade)}
    ${linha('Experiências e cursos', c.experiencias)}
    ${linha('Disponibilidade', c.disponibilidade)}
    ${Number(c.tem_curriculo)
      ? `<p class="perfil-linha"><a class="btn-outline" target="_blank" rel="noopener" href="api/curriculo.php?id=${Number(c.id)}">📄 Abrir currículo (PDF)</a></p>`
      : '<p class="perfil-linha">Este candidato não enviou PDF. O perfil acima é o currículo dele.</p>'}
    <p class="perfil-linha"><b>Andamento</b></p>
    <div class="status-botoes">
      ${['Em análise', 'Entrevista', 'Contratado', 'Não selecionado'].map(s =>
        `<button class="btn-outline${s === c.status ? ' ativo' : ''}" data-status="${s}">${s}</button>`).join('')}
    </div>
    <p class="subtitle">Ao mudar o andamento, o candidato recebe um aviso por e-mail.</p>
    <div class="modal-actions"><button class="btn-outline" data-fechar>Fechar</button></div>`);

  modal.querySelectorAll('[data-status]').forEach(botao => {
    botao.onclick = async () => {
      const botoes = modal.querySelectorAll('[data-status]');
      botoes.forEach(b => { b.disabled = true; });
      try {
        await chamarApi('candidaturas.php', { metodo: 'POST', corpo: { acao: 'status', id, status: botao.dataset.status } });
        botoes.forEach(b => b.classList.toggle('ativo', b === botao));
        carregarCandidatosDaEmpresa();
      } catch (erro) {
        alert(erro.message);
      } finally {
        botoes.forEach(b => { b.disabled = false; });
      }
    };
  });
}

function atualizarStatusCurriculo(tem) {
  const texto = document.getElementById('cvStatus');
  const remover = document.getElementById('btnRemoverCv');
  if (texto) texto.textContent = tem ? '✓ Currículo enviado. O contratante só o vê depois que você se candidata.' : 'Nenhum arquivo enviado. PDF de até 2 MB.';
  if (remover) remover.classList.toggle('hidden', !tem);
}

async function enviarCurriculo(input) {
  const arquivo = input.files[0];
  if (!arquivo) return;
  if (arquivo.size > 2 * 1024 * 1024) {
    alert('O PDF deve ter no máximo 2 MB.');
    input.value = '';
    return;
  }
  const corpo = new FormData();
  corpo.append('arquivo', arquivo);
  try {
    await chamarApi('curriculo.php', { metodo: 'POST', corpo });
    atualizarStatusCurriculo(true);
  } catch (erro) {
    alert(erro.message);
  }
  input.value = '';
}

async function removerCurriculo() {
  if (!confirm('Remover o seu currículo em PDF?')) return;
  try {
    await chamarApi('curriculo.php', { metodo: 'DELETE' });
    atualizarStatusCurriculo(false);
  } catch (erro) {
    alert(erro.message);
  }
}

// --- VER / OCULTAR SENHA ---
// Coloca um botão "Mostrar" ao lado de todo campo de senha (login, cadastro e redefinir senha).
function adicionarBotaoVerSenha() {
  document.querySelectorAll('input[type="password"]').forEach((input) => {
    if (input.parentElement.classList.contains('campo-senha')) return;
    const caixa = document.createElement('div');
    caixa.className = 'campo-senha';
    input.parentNode.insertBefore(caixa, input);
    caixa.appendChild(input);

    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'ver-senha';
    botao.textContent = 'Mostrar';
    botao.setAttribute('aria-label', 'Mostrar senha');
    botao.addEventListener('click', () => {
      const mostrar = input.type === 'password';
      input.type = mostrar ? 'text' : 'password';
      botao.textContent = mostrar ? 'Ocultar' : 'Mostrar';
      botao.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    });
    caixa.appendChild(botao);
  });
}
document.addEventListener('DOMContentLoaded', adicionarBotaoVerSenha);
