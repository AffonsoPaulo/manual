---
title: Textos da interface
description: Mude as palavras dos botões e das mensagens ou traduza-as para outro idioma.
order: 4
key: style.texts
---

# Textos da interface

"Buscar…", "Nesta página", "Página não encontrada": são os textos do próprio manual, e não das suas páginas. Eles seguem o idioma da aplicação e já vêm em português do Brasil e em inglês.

## Escolher o idioma

Se a aplicação está em um idioma e você quer o manual em outro, defina no arquivo `.env`:

```env
MANUAL_LOCALE=pt_BR
```

Sem essa linha, vale o `APP_LOCALE` da aplicação.

## Mudar um texto

Publique os arquivos de tradução:

```bash
php artisan vendor:publish --tag=manual-lang
```

Depois, abra `lang/vendor/manual/pt_BR/ui.php` e deixe só o que quiser mudar. Aqui, a caixa de busca faz uma pergunta e os avisos de cuidado ganham outro nome:

```php
return [
    'search_placeholder' => 'Do que você precisa?',
    'callout_caution' => 'Perigo',
];
```

Os textos que não estão no arquivo continuam vindo do pacote, inclusive os que forem criados em versões futuras.

## Traduzir para outro idioma

Com os arquivos publicados, copie a pasta `en` e dê a ela o código do idioma, como `es`, `fr` ou `pt_PT`. Depois, traduza os valores:

```php
// lang/vendor/manual/es/ui.php
return [
    'language_name' => 'Español',
    'search_placeholder' => 'Buscar…',
    'next' => 'Siguiente',
    // ...
];
```

O que ainda não estiver traduzido aparece em inglês, então você pode fazer aos poucos. `language_name` é o nome do idioma no [menu de idiomas](../organize/languages.md#mudar-os-nomes-no-menu), usado quando o PHP não tem a extensão `intl`.

Isto muda só a interface. Para escrever também as páginas em outro idioma, veja [Vários idiomas](../organize/languages.md).
