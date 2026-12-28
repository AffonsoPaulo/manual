---
title: Vários idiomas
description: Ofereça as mesmas páginas em mais de um idioma, traduzindo aos poucos.
order: 3
key: organize.languages
---

# Vários idiomas

O mesmo manual pode existir em mais de um idioma. Cada pessoa vê o seu, nos mesmos endereços, e pode trocar em um menu. Você não precisa ter tudo traduzido para começar.

Se você quer apenas os botões e as mensagens em outro idioma, e não as páginas, veja [Textos da interface](../style/texts.md).

## Incluir um segundo idioma

Imagine que o seu manual está em português e você quer oferecê-lo em espanhol.

### 1. Liste os idiomas

No arquivo [`config/manual.php`](../options/configuration.md#criar-o-arquivo-de-configuração), escreva os idiomas. Comece pelo principal, que é o que veem as pessoas de um idioma fora da lista:

```php
'languages' => ['pt_BR', 'es'],
```

### 2. Separe as páginas em pastas

Crie uma pasta para cada idioma, com o nome que usou na lista, e mova para `pt_BR` tudo o que você já tem. Só a pasta `_images` fica onde está:

```
docs/manual
├── _images/                  imagens de todos os idiomas
├── pt_BR/
│   ├── index.md
│   └── primeiros-passos.md
└── es/
```

A partir de agora, as páginas fora dessas pastas são ignoradas.

### 3. Traduza a primeira página

Copie `pt_BR/primeiros-passos.md` para `es/primeiros-passos.md` e traduza o texto. **Mantenha o nome do arquivo**, porque é ele que liga uma página à sua tradução. Se a página tem uma [`key`](../write/page-settings.md#dar-um-nome-fixo-à-página), mantenha também.

Abra `/manual/primeiros-passos`. Ao lado do botão de tema, há agora um menu de idiomas. Escolha *Español*, e a página troca sem mudar de endereço.

### 4. Traduza os botões

Os botões e as mensagens do manual já vêm em português do Brasil e em inglês. Para o espanhol, [traduza a interface](../style/texts.md#traduzir-para-outro-idioma). Enquanto não fizer isso, eles aparecem em inglês.

### 5. Veja o que falta

O `manual:build` lista as páginas sem tradução, e isso não o faz falhar:

```bash
php artisan manual:build
```

```
Not translated to "es": pt_BR/clientes/cadastrar-um-cliente.md
```

> [!TIP]
> Em um manual novo, defina `languages` antes de rodar `manual:init`, e as primeiras páginas já nascem na pasta de cada idioma. Depois, `manual:make "Primeiros passos" --language=es` escolhe em qual delas criar.

## Publicar antes de traduzir tudo

Uma página que ainda não foi traduzida abre em um idioma que a tem, com o menu e a busca também nesse idioma. Os links para ela funcionam do mesmo jeito, inclusive com `doc()` e `doc_public()`. Quando você criar a tradução, os mesmos links passam a abri-la.

## Traduzir uma captura de tela

As imagens em `_images` aparecem em todos os idiomas. Se uma delas mostra textos, coloque a versão traduzida na pasta do idioma, com o mesmo nome:

```
docs/manual
├── _images/login.png         todos os idiomas
└── es/_images/login.png      só o espanhol
```

As páginas continuam escrevendo `@image/login.png`, e cada idioma mostra a sua.

## Como o manual escolhe o idioma

Quando alguém abre o manual, ele procura nesta ordem:

1. O idioma que a pessoa já escolheu no menu, guardado em um cookie chamado `manual_language`, que vale só para o manual.
2. O idioma da aplicação: o `APP_LOCALE`, ou o que ela definiu para a pessoa com `App::setLocale()`.
3. O primeiro da lista `languages`.

Uma variante também conta: quem usa `es_MX` vê `es`. Para que o manual comece em um idioma diferente do da aplicação, defina `MANUAL_LOCALE=es` no arquivo `.env`.

Ao trocar de idioma, a pessoa continua na mesma página. Se ela não estiver traduzida, vai para a página inicial.

## Mudar os nomes no menu

Com a extensão `intl` do PHP, cada idioma aparece com o próprio nome, como *Español*. O país só aparece quando há duas variantes, como *Português (Brasil)* e *Português (Portugal)*. Sem a extensão, idiomas que não são português ou inglês aparecem pelo código, `es`.

Para escolher os nomes, escreva-os na lista:

```php
'languages' => ['pt_BR' => 'Português', 'es' => 'Español (Latinoamérica)'],
```

## Usar o menu de idiomas da sua aplicação

Se a aplicação já tem um menu de idiomas, dois menus confundiriam. Desligue o do manual:

```php
'language_switcher' => false,
```

O manual passa a seguir só a aplicação e ignora escolhas antigas. Se ela define o idioma em um middleware próprio, inclua-o também no manual, depois do `web`:

```php
'middleware' => ['web', App\Http\Middleware\SetLocale::class],
```

## Como escrever o código de um idioma

Os códigos seguem a ISO 15897, como no Laravel: `es` só para o idioma, `pt_BR` ou `en_GB` quando o país importa. A configuração também entende `pt-br`, mas a pasta precisa se chamar `pt_BR`. Se não for assim, o `manual:build` avisa qual é o nome certo.
