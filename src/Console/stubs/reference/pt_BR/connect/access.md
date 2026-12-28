---
description: Deixe o manual público, exija login ou restrinja só algumas seções e páginas.
order: 1
icon: lock
---

# Controle de acesso

Por padrão, o manual é público: qualquer pessoa com a URL consegue ler. Isso é ótimo para uma central de ajuda aberta, mas não para um manual interno. Decida quem pode ler antes de publicar.

O acesso é controlado por middlewares, como em qualquer rota do Laravel. Você pode restringir o manual inteiro, uma seção ou uma página.

## Restringir o manual inteiro

Em `config/manual.php`, adicione o middleware `auth`:

```php
'middleware' => ['web', 'auth'],
```

Para testar, abra o manual em uma janela anônima: você será redirecionado para a tela de login. Mantenha o `web` em primeiro lugar, porque é ele que inicia a sessão. A aplicação também precisa ter uma rota chamada `login`, para onde o `auth` leva o visitante.

## Restringir uma seção

Escreva `middleware` no início do `index.md` da seção:

```md
---
middleware: auth
---

# Notas fiscais
```

A regra vale para todas as páginas da pasta, inclusive as das subpastas. O `index.md` da raiz segue a mesma lógica: uma regra nele vale para o manual inteiro.

Quem não tem acesso não vê a seção no menu, na busca, nos cartões nem nos botões *Anterior* e *Próxima*. Se abrir a URL direto, o middleware responde: o `auth` leva para o login e, depois dele, de volta à página.

[!NOTE]
Se o seu texto tem um link para uma página restrita, ele continua visível para todos. O título que você escreveu também. O que fica protegido é a página do outro lado. Nos cartões, o item some da tela, mas o que você escreveu nele ainda é encontrado pela busca e copiado com a página.
[/NOTE]

## Restringir uma página

O campo é o mesmo, no início da página:

```yaml
middleware: auth
```

As regras se somam. Em uma seção que exige login, uma página com `can:fechar-mes` pede as duas coisas: o login e a permissão.

## Restringir arquivos, imagens e vídeos

Um arquivo tem o próprio endereço, e a regra da página em que ele aparece não o protege. Para restringir uma pasta de `_files` ou de `_media`, crie um `index.md` dentro dela:

```
docs/manual/
└── _files/
    ├── guia-rapido.pdf      todos
    └── financeiro/
        ├── index.md         a regra da pasta
        ├── contrato.pdf
        └── tabela.xlsx
```

Nesse `index.md`, escreva só o `middleware`:

```yaml
---
middleware: auth
---
```

A regra vale para tudo o que está na pasta, inclusive nas subpastas, e para as versões em outros idiomas.

Para restringir só alguns arquivos da pasta, use `files`, com o nome de cada um:

```yaml
---
middleware: auth
files:
  contrato.pdf: can:ler-contratos
---
```

As regras se somam: aqui, `tabela.xlsx` pede o login, e `contrato.pdf` pede o login e a permissão. O `middleware` é opcional. Para proteger um arquivo que está direto em `_files`, use `files` no `_files/index.md`.

O `manual:build` avisa quando um arquivo só é usado em páginas restritas, mas está aberto para todos, e mostra a linha que falta:

```
"_files/contrato.pdf" is only used in restricted pages, but everyone who opens the manual can open it. Restrict it in "_files/index.md", below "files": contrato.pdf: auth.
```

Se ele deve mesmo ficar aberto, escreva `contrato.pdf: []` em `files`, e o aviso some.

## Exigir uma permissão

Se nem todos os usuários podem ler, crie uma permissão no método `boot` de `app/Providers/AppServiceProvider.php`:

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::define('ler-notas', fn (User $user) => $user->is_admin);
}
```

Depois, exija essa permissão com `can`. Em uma seção ou página:

```yaml
middleware: [auth, can:ler-notas]
```

No manual inteiro:

```php
'middleware' => ['web', 'auth', 'can:ler-notas'],
```

Usuários autenticados sem a permissão recebem um erro 403.

## Usar outros middlewares

Qualquer middleware da aplicação funciona, pelo apelido ou pelo nome da classe. Se ele recebe mais de um valor, coloque entre aspas, porque a vírgula também separa os itens da lista:

```yaml
middleware: [auth, "role:admin,financeiro"]
```

Prefira os que só verificam o acesso, sem gravar dados nem depender da URL, porque eles também decidem o que aparece no menu e na busca. Páginas com `signed` nunca aparecem neles.

## Conferir as regras

O `manual:build` lista os middlewares das seções e das páginas, com a quantidade de páginas em cada caso, e avisa se algum nome não existe:

```
Pages with the middleware "auth, can:ler-notas": 6
```

Na dúvida, o acesso é negado. Se o nome estiver errado ou o arquivo tiver um erro, a seção fica fechada para todos até você corrigir. Em manuais com [vários idiomas](../organize/languages.md), a regra de um arquivo vale para o mesmo arquivo nos outros idiomas e para as traduções que abrem na mesma URL.

## O que é protegido

- **As páginas e a busca.** Cada leitor só encontra o que pode abrir.
- **As imagens, os vídeos e os [arquivos para baixar](../write/files.md)**, pelas regras do manual inteiro e pelas [da pasta e do arquivo](#restringir-arquivos-imagens-e-vídeos). As de uma seção ou página não valem para eles.

[!CAUTION]
O campo [`hidden`](../write/page-settings.md#ocultar-uma-página) não protege nada. Ele só tira a página do menu e da busca: quem tiver a URL ainda consegue abri-la.
[/CAUTION]
