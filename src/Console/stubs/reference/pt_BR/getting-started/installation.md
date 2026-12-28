---
title: Instalação
description: De uma aplicação Laravel que já existe a um manual que você pode abrir.
order: 1
key: getting-started.installation
---

# Instalação

## Requisitos

- PHP **8.3** ou mais recente, com as extensões `dom`, `fileinfo`, `libxml` e `mbstring`
- Laravel **12** ou **13**
- Opcional: a extensão `intl`, que dá nome aos idiomas no menu de um manual com [vários idiomas](../writing/languages.md)

## Instalar

```bash
composer require affonsopaulo/manual
php artisan manual:init
```

O segundo comando cria uma página inicial, uma seção e uma página de exemplos de Markdown, e mostra o endereço do manual. Abra: não há mais nada para registrar ou publicar.

As primeiras páginas são escritas no idioma da aplicação (`APP_LOCALE`), em português do Brasil ou inglês.

> [!IMPORTANT]
> **O manual é público por padrão.** Se o conteúdo não é para todos, [restrinja o acesso](../customizing/integration.md#restringir-o-acesso) antes de publicar.

## Próximos passos

- [Seu primeiro manual](first-manual.md): das páginas iniciais a um manual de verdade.
- [Configuração](../reference/configuration.md): todas as opções. Os padrões bastam para começar.
