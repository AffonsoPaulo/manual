---
description: Adicione os seus estilos e scripts ou substitua os do pacote.
order: 3
icon: code-xml
---

# CSS e JavaScript

Quando a [configuração de cores e fontes](appearance.md) não for suficiente, adicione os seus próprios arquivos. Eles são carregados depois dos arquivos do pacote, então as suas regras têm prioridade.

## Adicionar um arquivo CSS

Crie o arquivo na pasta `public/`. Por exemplo, `public/css/manual.css`:

```css
@import url('https://fonts.googleapis.com/css2?family=Inter&display=swap');

/* Esconde o atalho exibido no campo de busca */
.manual-search-kbd { display: none; }

/* Adiciona uma borda às capturas de tela */
.manual-article img { border: 1px solid var(--border); }
```

Depois, informe o caminho na configuração:

```php
'assets' => [
    'css' => ['css/manual.css'],
],
```

As classes do pacote começam com `manual-`, e os [tokens](appearance.md#tokens) estão disponíveis como variáveis CSS: `var(--accent)`, `var(--border)` e assim por diante. Use essas variáveis para que o seu CSS funcione nos dois temas.

## Adicionar um script

Funciona da mesma forma. Este exemplo, em `public/js/manual.js`, faz os links externos abrirem em outra aba:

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

Você pode listar vários arquivos e também usar URLs completas.

## Substituir um arquivo do pacote

Para editar um arquivo do pacote em vez de acrescentar regras, publique os arquivos:

```bash
php artisan vendor:publish --tag=manual-assets
```

Os arquivos em `public/vendor/manual` passam a ser usados no lugar dos originais. **Mantenha apenas os que você alterar** e apague os demais. Para esses, vale a versão do pacote, sempre atualizada. A exceção é o `fonts.css`, que depende da pasta `fonts`, no mesmo diretório.

## Usar só o seu CSS

Se o manual deve usar apenas o CSS da sua aplicação, desative todos os estilos e scripts do pacote:

```php
'assets' => [
    'enabled' => false,
    'css' => ['css/app.css'],
],
```

As páginas ficam sem nenhum estilo, prontas para receber o seu. Atenção: a busca, a troca de tema, as preferências de leitura, as abas de código, os botões de copiar e o menu em telas pequenas dependem dos scripts do pacote e também deixam de funcionar.

## Content Security Policy

Se a aplicação usa `Vite::useCspNonce()`, o nonce é aplicado aos scripts e aos estilos embutidos do manual. Os arquivos CSS são servidos pelo mesmo domínio, então `style-src 'self'` já é suficiente para eles.

## Navegadores compatíveis

Os estilos do pacote funcionam no Chrome e no Edge 123, no Firefox 121, no Safari 17.5 e em versões mais recentes.
