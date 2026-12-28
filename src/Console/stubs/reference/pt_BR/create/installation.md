---
description: Adicione o pacote a uma aplicação Laravel e abra a primeira página.
order: 1
icon: download
---

# Instalação

## Requisitos

- Laravel **12** ou **13**
- PHP **8.3** ou superior, com as extensões `dom`, `fileinfo`, `libxml` e `mbstring`, que já vêm ativas na maioria das instalações

Se o manual vai ter [mais de um idioma](../organize/languages.md), vale a pena instalar também a extensão `intl`. Ela é opcional e permite que o seletor de idioma mostre o nome de cada um, como *Español*.

## Instalar o pacote

Na raiz do projeto, instale o pacote com o Composer:

```bash
composer require affonsopaulo/manual
```

Depois, gere as primeiras páginas:

```bash
php artisan manual:init
```

O comando lista os arquivos criados e, no final, mostra a URL do manual:

```
created guia/como-escrever.md
created guia/index.md
created index.md
Manual scaffold complete: 3 created, 0 overwritten, 0 skipped.
Edit the files in /app/docs/manual
See them at http://localhost/manual
```

Abra essa URL no navegador. O manual já está no ar, com uma página inicial e uma seção de exemplo. As páginas são criadas no idioma definido em `APP_LOCALE`: português do Brasil ou inglês.

## O que foi criado

Tudo fica em `docs/manual`, uma pasta comum do projeto, que deve ir para o Git junto com o código:

```
docs/manual
├── _images/               capturas de tela e outras imagens
├── index.md               página inicial
└── guia/                  uma seção do menu
    ├── index.md
    └── como-escrever.md   exemplos para copiar
```

Faça um teste: abra o `index.md`, mude uma frase, salve e volte ao navegador: a página se atualiza sozinha. O trabalho no dia a dia é só isso.

[!IMPORTANT]
**Por padrão, o manual é público.** Qualquer pessoa que tenha a URL consegue ler. Se o conteúdo é interno ou só para quem tem conta, [restrinja o acesso](../connect/access.md) antes de publicar.
[/IMPORTANT]

## Consultar esta documentação localmente

As páginas que você está lendo também vêm com o pacote. Para tê-las à mão, use um projeto de teste, já que no projeto do seu manual elas se misturariam às suas páginas. Nele, rode:

```bash
php artisan manual:init --reference
```

## Próximo passo

As páginas de exemplo mostram que tudo está funcionando, mas ainda não dizem nada sobre o seu sistema. É o que você vai resolver em [Seu primeiro manual](first-manual.md).
