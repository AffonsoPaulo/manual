---
title: CSS e JavaScript
description: Inclua os seus estilos e scripts ou troque os do pacote.
order: 2
key: style.css-and-scripts
---

# CSS e JavaScript

Quando as [cores e medidas](appearance.md) não bastarem, você pode incluir os seus próprios arquivos. Eles são carregados depois dos do pacote, então as suas regras valem mais.

## Incluir um arquivo CSS

Crie o arquivo dentro de `public/`, por exemplo `public/css/manual.css`:

```css
@import url('https://fonts.googleapis.com/css2?family=Inter&display=swap');

/* Esconde o atalho mostrado na caixa de busca */
.manual-search-kbd { display: none; }

/* Dá uma borda às capturas de tela */
.manual-article img { border: 1px solid var(--border); }
```

Depois, inclua o caminho na configuração:

```php
'assets' => [
    'css' => ['css/manual.css'],
],
```

As classes do pacote começam com `manual-`, e os [tokens](appearance.md#tokens) estão disponíveis como variáveis: `var(--accent)`, `var(--border)` e assim por diante. Use-os para que o seu CSS funcione nos dois temas.

## Incluir um script

O caminho é o mesmo. Este exemplo, em `public/js/manual.js`, abre em outra aba os links para outros sites:

```js
document.querySelectorAll('.manual-article a[href^="http"]').forEach(link => {
    if (link.host !== location.host) {
        link.target = '_blank';
        link.rel = 'noopener';
    }
});
```

```php
'assets' => [
    'css' => ['css/manual.css'],
    'js' => ['js/manual.js'],
],
```

Você pode listar vários arquivos e também endereços completos.

## Trocar um arquivo do pacote

Para editar um arquivo do pacote em vez de somar regras, publique as cópias:

```bash
php artisan vendor:publish --tag=manual-assets
```

Os arquivos em `public/vendor/manual` passam a ser usados no lugar dos originais. **Mantenha só os que você mudar** e apague os outros, para que eles continuem recebendo as melhorias do pacote. A exceção é `fonts.css`, que precisa da pasta `fonts` ao lado.

## Começar do zero

Se o manual vai usar só o CSS da sua aplicação, desligue todos os estilos e scripts do pacote:

```php
'assets' => [
    'enabled' => false,
    'css' => ['css/app.css'],
],
```

As páginas ficam sem nenhum estilo, prontas para o seu. A busca, o botão de tema e o menu das telas pequenas dependem dos scripts do pacote e também param de funcionar.

## Se a aplicação usa Content Security Policy

Os scripts e o estilo embutido do manual recebem o nonce de `Vite::useCspNonce()`, se a aplicação o usar. Os arquivos CSS vêm do mesmo domínio, então `style-src 'self'` já os permite.

## Navegadores

A aparência do pacote funciona no Chrome e no Edge 123, no Firefox 121, no Safari 17.5 e nas versões seguintes.
