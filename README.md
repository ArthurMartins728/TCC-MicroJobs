# MicroJobs

Plataforma web que conecta **profissionais** a **pequenos negócios** para vagas rápidas, com foco em segurança contra golpes e vagas falsas.

> Projeto acadêmico (TCC). Site publicado em: **https://microjobs.site.je**

---

## Sobre o projeto

Pequenos negócios têm dificuldade para encontrar mão de obra de forma rápida, e quem procura trabalho muitas vezes encontra golpes e vagas falsas. O MicroJobs aproxima os dois lados com um fluxo simples e com regras de segurança e privacidade desde o início.

### Perfis de usuário

| Perfil | O que faz |
|---|---|
| **Profissional** | Cria conta, busca vagas, se candidata, acompanha o andamento, envia o currículo em PDF e denuncia vagas suspeitas |
| **Contratante** (empresa ou pessoa física) | Publica vagas, vê os candidatos agrupados por vaga, abre o perfil, chama pelo WhatsApp e atualiza o andamento |

## Funcionalidades

- Cadastro com **confirmação de e-mail** por link com prazo de validade
- Login com **bloqueio de tentativas repetidas** e recuperação de senha por e-mail
- Botão **mostrar / ocultar senha**
- Validação de **CPF** e **CNPJ** (dígitos verificadores) e consulta da situação do CNPJ
- Preenchimento automático de endereço pelo **CEP** (ViaCEP)
- Publicação de vagas com faixa salarial (campo de dinheiro com máscara), prazo de inscrição e modalidade (presencial, híbrido ou remoto)
- Busca de vagas por cargo, local e categoria
- Candidatura com mensagem opcional e **andamento** (Enviada, Vista, Em análise, Entrevista, Contratado, Não selecionado)
- **Filtro de candidatos por vaga** e por andamento, no painel da empresa
- Aviso por e-mail ao candidato quando o andamento muda
- **Denúncia de vagas**: com 3 denúncias de pessoas diferentes, a vaga é suspensa automaticamente
- Limite de 2 vagas abertas para contas novas sem CNPJ verificado, nos primeiros 7 dias
- Layout **responsivo**, pensado para o celular
- Termos de Uso e Política de Privacidade (LGPD)

## Segurança e privacidade

- Senhas guardadas com **hash** (`password_hash`)
- Consultas ao banco com **prepared statements** (PDO)
- Tokens de confirmação e de recuperação de senha guardados como hash, com prazo de validade
- A empresa só vê **telefone e e-mail** do candidato depois de abrir o perfil dele
- Currículos em PDF ficam em pasta **bloqueada ao acesso direto** (`storage/`), com nome aleatório e limite de 2 MB
- O WhatsApp da vaga só aparece para usuários logados
- Erros do servidor são devolvidos em JSON e o detalhe técnico só aparece em `localhost`
- Arquivos com senhas (`email-config.php` e as credenciais do banco em produção) **não vão para o Git**

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Front-end | HTML, CSS e JavaScript puro (sem frameworks) |
| Back-end | PHP 8 (API que devolve JSON) |
| Banco de dados | MySQL / MariaDB (7 tabelas) |
| E-mail | [PHPMailer](https://github.com/PHPMailer/PHPMailer) via SMTP |
| Serviços externos | ViaCEP (CEP) e BrasilAPI (CNPJ) |
| Ambiente local | XAMPP (Apache + MySQL) |
| Hospedagem | InfinityFree |

Arquitetura **cliente-servidor**: o navegador chama a API em `api/*.php`, que consulta o banco e responde em JSON.

## Estrutura de pastas

```
MicroJobs/
├── index.html                    # Página inicial
├── vagas.html                    # Lista pública de vagas
├── cadastro.html / login.html    # Cadastro e entrada
├── esqueci-senha.html            # Recuperação de senha
├── redefinir-senha.html
├── verificar-email.html          # Confirmação de e-mail
├── dashboard-profissional.html   # Painel do profissional
├── dashboard-empresa.html        # Painel do contratante
├── termos.html / privacidade.html
├── app.js                        # Lógica do front-end
├── styles.css
├── conexao.php                   # Conexão com o banco (padrão: XAMPP)
├── email-config.php              # Config. de e-mail (NÃO vai para o Git)
├── MicroJobs.sql                 # Banco de dados
├── api/
│   ├── _bootstrap.php            # Sessão, erros e funções comuns
│   ├── _email.php                # Envio de e-mail
│   ├── _validacao.php            # CPF, CNPJ e domínio de e-mail
│   ├── cadastro.php, login.php, logout.php, sessao.php
│   ├── verificar.php, reenviar-verificacao.php
│   ├── esqueci-senha.php, redefinir-senha.php
│   ├── vagas.php, candidaturas.php, denuncias.php
│   ├── perfil.php, curriculo.php
│   └── PHPMailer/src/            # Biblioteca (baixar à parte)
└── storage/
    └── .htaccess                 # Bloqueia acesso direto (currículos e logs)
```

## Banco de dados

Tabelas: `usuarios`, `profissionais`, `empresas`, `vagas`, `candidaturas`, `tentativas_login` e `denuncias`.

## Como rodar localmente (XAMPP)

1. Instale o [XAMPP](https://www.apachefriends.org) (PHP 8 ou superior).
2. Copie o projeto para `C:\xampp\htdocs\MicroJobs`, de modo que o `index.html` fique direto nessa pasta.
3. No **XAMPP Control Panel**, inicie o **Apache** e o **MySQL**.
4. Abra `http://localhost/phpmyadmin`, vá na aba **Importar** (sem selecionar banco) e envie o `MicroJobs.sql`. Isso cria o banco `microvibe_db`.
5. Baixe o [PHPMailer](https://github.com/PHPMailer/PHPMailer) e copie `Exception.php`, `PHPMailer.php` e `SMTP.php` para `api/PHPMailer/src/`.
6. Crie o `email-config.php` na raiz (veja abaixo).
7. Acesse `http://localhost/MicroJobs/index.html`.

Abra sempre pelo endereço `http://localhost/...`, e não clicando duas vezes no arquivo.

### Configuração de e-mail

O `email-config.php` não está no repositório. Crie-o na raiz do projeto:

```php
<?php
return [
    'modo_dev'       => true,                 // true = não envia e-mail e mostra o link na tela
    'smtp_host'      => 'smtp.gmail.com',
    'smtp_porta'     => 587,
    'smtp_usuario'   => 'seu-email@gmail.com',
    'smtp_senha'     => '',                   // Senha de app do Google (16 letras, sem espaços)
    'remetente'      => 'seu-email@gmail.com',
    'nome_remetente' => 'MicroJobs',
    'base_url'       => '',                   // Em produção: https://seu-site.com.br

    'mostrar_erro_envio' => true,             // false em produção
    'validar_dominio'    => true,
];
```

Para enviar e-mails de verdade, use `'modo_dev' => false` e uma [Senha de app](https://myaccount.google.com/apppasswords) do Google.

> **Atenção:** com `modo_dev` ligado, a tela mostra um botão para confirmar o e-mail sem receber a mensagem. Use só para testes locais. Em produção, mantenha `false`.

## Publicação (hospedagem)

1. Crie o banco pela hospedagem e importe o `MicroJobs.sql`, sem as linhas `CREATE DATABASE` e `USE`, que a hospedagem costuma bloquear.
2. Edite o `conexao.php` do **servidor** com host, nome do banco, usuário e senha. Não envie essa versão ao Git.
3. Envie os arquivos para a pasta `htdocs` (o `index.html` deve ficar direto nela), crie o `email-config.php` no servidor e envie o PHPMailer.
4. Confira que `storage/emails.log` e `storage/.htaccess` retornam **403 ou 404** no navegador.
5. Teste o fluxo completo pelo celular.

## Metodologia

Desenvolvimento **incremental e iterativo**, em ciclos de levantamento de requisitos, desenvolvimento por funcionalidades, testes funcionais e correção. Código versionado no Git e no GitHub.

## Testes

Testes **funcionais manuais**, de ponta a ponta, com os dois perfis: cadastro, confirmação de e-mail, publicação de vaga, candidatura, mudança de andamento, recuperação de senha e envio de currículo. A responsividade foi testada simulando celulares no navegador. Não há testes automatizados.

## Limitações e trabalhos futuros

- Botão para o usuário **excluir a própria conta** (LGPD)
- Painel de **moderação das denúncias**
- **Edição** de vagas já publicadas
- Anti-robô no cadastro (por exemplo, Cloudflare Turnstile)
- E-mail por domínio próprio, em vez de conta Gmail (limite diário de envios)
- Testes automatizados e testes com usuários reais

## Responsável

Projeto desenvolvido por **Arthur Martins Godinho, Heitor Nogueira da Silva, João Pedro Gonçalves dos Santos, Leonardo Soares Carneiro Barbosa, Matheus Fernandes Bueno, Matheus Isaac Borba e Victor Hugo Godinho Jesus** — Cotia/SP.
Contato: microjobs859@gmail.com

---

*Projeto acadêmico, sem fins comerciais. Os Termos de Uso e a Política de Privacidade são modelos iniciais e devem ser revisados por um profissional do direito antes de uso comercial.*
