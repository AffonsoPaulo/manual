---
description: Tudo o que você pode usar no texto de uma página, com exemplos para copiar.
order: 1
icon: type
---

# Textos, códigos e tabelas

As páginas são escritas em Markdown, o mesmo formato dos arquivos README do GitHub. Se você já escreveu um README, vai se sentir em casa. Se não, basta copiar os exemplos e trocar o texto.

## Formatação básica

Deixe uma linha em branco entre os parágrafos. Para quebrar a linha sem começar outro, termine-a com `\`. Para o resto, use marcações simples:

```md
Clique em **Emitir nota** e confira o valor *total*. O arquivo gerado se chama `nota.pdf`.

- Um item
- Outro item

1. Primeiro passo
2. Segundo passo
```

O resultado é este:

Clique em **Emitir nota** e confira o valor *total*. O arquivo gerado se chama `nota.pdf`.

- Um item
- Outro item

1. Primeiro passo
2. Segundo passo

Uma boa convenção é usar negrito para o que aparece na tela, como nomes de botões, e crases para o que o usuário digita. Caminhos do Windows também precisam de crases, ou algumas barras somem.

## Títulos

Toda página começa com um único `#`, que é o título dela. Use `##` para as partes principais e `###` para as subdivisões. Deixe um espaço depois do `#`, e também do `-` e do `1.` das listas:

```md
# Emitir uma nota

## Antes de começar

## Emissão

### Emitir várias notas de uma vez
```

A partir de duas partes, a página ganha o sumário "Nesta página", que acompanha a leitura. Ele fica ao lado do texto e, em telas menores, vira um menu no topo. O sumário inclui os títulos de `##` a `####`.

Para um passo a passo, numere as partes: `## 1. Instale o pacote`, `## 2. Crie uma página`. Com duas ou mais, cada número vira um marcador ao lado do texto, como em [Seu primeiro manual](../create/first-manual.md).

Cada título tem um link próprio. Passe o mouse sobre ele e clique no `#` para abrir esse link, que pode ser copiado e compartilhado. Para usá-lo em outra página do manual, veja [Link para uma parte da página](links.md#link-para-uma-parte-da-página).

## Avisos

Para destacar uma informação que não pode passar despercebida, coloque o texto entre `[!WARNING]` e `[/WARNING]`:

```md
[!WARNING]
Depois de emitida, a nota não pode ser editada.
[/WARNING]
```

[!WARNING]
Depois de emitida, a nota não pode ser editada.
[/WARNING]

Existem cinco tipos. Para escolher, pense no que acontece se alguém não ler o aviso:

[!NOTE]
`[!NOTE]`: informação útil, mas dispensável.
[/NOTE]

[!TIP]
`[!TIP]`: um jeito melhor ou mais rápido de fazer a mesma coisa.
[/TIP]

[!IMPORTANT]
`[!IMPORTANT]`: sem isso, não funciona.
[/IMPORTANT]

[!WARNING]
`[!WARNING]`: ignorar pode causar um problema.
[/WARNING]

[!CAUTION]
`[!CAUTION]`: ignorar pode causar perda de dados ou um prejuízo maior.
[/CAUTION]

O tipo é sempre escrito em inglês, mas o título do aviso aparece no idioma do manual. Para usar outro, escreva `[!WARNING title="Não tem volta"]`. Dentro do aviso, você pode usar listas, códigos e links. A sintaxe do GitHub, com `> [!WARNING]`, também funciona, mas sem um título próprio.

## Blocos de código

Coloque o código entre duas linhas com três crases e informe a linguagem na primeira:

````md
```php
Invoice::issue($order);
```
````

```php
Invoice::issue($order);
```

A linguagem define o realce de sintaxe e aparece no topo do bloco, ao lado do botão de copiar. Sem linguagem, ou com `text`, o bloco aparece sem realce, o que é bom para a saída de um comando.

Se uma linha não couber no bloco, aparecem uma barra de rolagem e um botão para ativar a quebra de linha. Para que o código já apareça com as linhas quebradas, escreva `wrap` depois da linguagem:

````md
```bash wrap
php artisan manual:make "notas/Emitir uma nota" --order 1 --description "Do pedido até a nota chegar ao e-mail do cliente." --key notas.emitir
```
````

A continuação da linha fica recuada, para não ser confundida com outro comando, e o texto copiado não leva as quebras. Para mudar esse comportamento no manual inteiro, veja [Conteúdo mais largo que a página](../style/layout.md#conteúdo-mais-largo-que-a-página).

Para chamar a atenção para algumas linhas, informe os números delas em `mark`:

````md
```php mark="2,4-5"
$invoice = Invoice::issue($order);
$invoice->send();

Log::info('Nota enviada.');
return $invoice;
```
````

```php mark="2,4-5"
$invoice = Invoice::issue($order);
$invoice->send();

Log::info('Nota enviada.');
return $invoice;
```

## Código em abas

Abas são úteis quando há mais de uma forma de fazer a mesma coisa ou quando os códigos formam uma sequência curta. Dê um nome a cada bloco com `tab` e coloque um logo depois do outro:

````md
```bash tab="Instalar"
composer require affonsopaulo/manual
php artisan manual:init
```

```bash tab="Criar página"
php artisan manual:make "Primeiros passos"
```

```bash tab="Verificar"
php artisan manual:build
```
````

O resultado é este:

```bash tab="Instalar"
composer require affonsopaulo/manual
php artisan manual:init
```

```bash tab="Criar página"
php artisan manual:make "Primeiros passos"
```

```bash tab="Verificar"
php artisan manual:build
```

Se houver um texto entre dois blocos, eles ficam em grupos separados. Um bloco sozinho com `tab` não vira aba: o nome apenas substitui a linguagem no topo, o que serve para mostrar o nome de um arquivo.

Para colocar textos e imagens em abas, use o bloco [`[!TABS]`](blocks.md#conteúdo-em-abas).

Quando o leitor escolhe uma aba, os outros grupos que têm uma aba com o mesmo nome acompanham a escolha. Experimente trocar o gerenciador de pacotes aqui:

```bash tab="npm"
npm install
npm run build
```

```bash tab="pnpm"
pnpm install
pnpm build
```

```bash tab="yarn"
yarn install
yarn build
```

Este outro grupo muda junto:

```bash tab="npm"
npm run dev
```

```bash tab="pnpm"
pnpm dev
```

```bash tab="yarn"
yarn dev
```

O botão de copiar leva apenas o código da aba aberta. A busca encontra o conteúdo de todas elas e, na impressão, elas saem uma abaixo da outra.

## Tabelas

Use tabelas para comparar itens com as mesmas características. Separe as colunas com `|`:

```md
| Plano  | Preço | Ativo |
| ------ | ----: | :---: |
| Básico |    10 |  sim  |
| Equipe |    40 |  sim  |
```

| Plano  | Preço | Ativo |
| ------ | ----: | :---: |
| Básico |    10 |  sim  |
| Equipe |    40 |  sim  |

A segunda linha, com os traços, é obrigatória, assim como uma linha em branco depois da tabela. Os dois-pontos nela definem o alinhamento da coluna: `----:` alinha à direita e `:---:` centraliza. Para escrever `|` dentro de uma célula, mesmo em código, use `\|`. Se a tabela não couber na página, só ela ganha barra de rolagem. Também dá para [deixar que ela ocupe mais espaço](../style/layout.md#conteúdo-mais-largo-que-a-página).

## Listas de tarefas

Para montar um checklist, comece os itens com `[ ]` ou `[x]`:

```md
- [x] Cliente cadastrado
- [ ] Nota emitida
```

- [x] Cliente cadastrado
- [ ] Nota emitida

As caixas são apenas ilustrativas: o leitor não consegue marcá-las.

## HTML e outros recursos

Por segurança, o HTML escrito nas páginas é removido. Uma tag `<script>`, por exemplo, poderia executar código no navegador de quem lê. O mesmo acontece com qualquer palavra entre `<` e `>`, como `<nome>`. Para mostrá-la, use crases ou escreva `\<nome>`. Se só pessoas de confiança editam o manual, você pode [liberar o uso de HTML](../options/configuration.md#permitir-html-nas-páginas).

Para criar botões, cartões e aberturas de página, você não precisa de HTML: use os [blocos prontos](blocks.md). Para recursos como notas de rodapé, [adicione uma extensão do Markdown](../options/configuration.md#adicionar-extensões-do-markdown).
