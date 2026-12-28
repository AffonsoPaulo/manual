---
description: Agrupe as páginas em pastas e defina a ordem em que elas aparecem.
order: 1
icon: list-tree
---

# Menu e seções

O menu reflete a estrutura de pastas do manual. Não há uma lista de páginas para manter: basta criar, mover ou apagar um arquivo para o menu se atualizar.

## Criar uma seção

Crie uma pasta e coloque páginas dentro dela:

```
docs/manual
├── index.md
├── notas/
│   ├── cancelar-uma-nota.md
│   └── emitir-uma-nota.md
└── clientes/
    └── cadastrar-um-cliente.md
```

O menu passa a ter as seções "Clientes" e "Notas", que podem ser expandidas e recolhidas. O nome vem da pasta: `contas-a-pagar`, por exemplo, aparece como "Contas a pagar". Para escrevê-lo do seu jeito, crie a página da seção, como explicado a seguir.

Uma seção pode conter outras. Se você criar `clientes/documentos/`, "Documentos" aparece dentro de "Clientes".

## Criar a página da seção

Sem uma página própria, clicar no nome da seção só expande e recolhe o menu. Para criar essa página, adicione um arquivo `index.md` à pasta. Ele pode ter apenas o título:

```md
# Notas fiscais
```

A página mostra um cartão para cada item da seção, com título e descrição, e se atualiza sozinha. O título também passa a ser o nome da seção no menu. É assim que uma pasta chamada `servicos` aparece como "Serviços", com cedilha.

Só os cartões, porém, dizem pouco a quem acabou de chegar. O ideal é escrever uma introdução, explicando o que a seção ensina e por onde começar. Quando o arquivo tem texto, os cartões deixam de ser automáticos, e você escolhe onde eles entram com `[!CARDS from=pages]`:

```md
---
description: Emita, cancele e consulte notas.
---

# Notas fiscais

Aprenda a emitir uma nota, corrigir erros e consultar as notas antigas. Se é a sua primeira vez, comece por [Emitir uma nota](emitir-uma-nota.md).

## Páginas desta seção
[!CARDS from=pages]
```

O `index.md` da raiz é a página inicial do manual e pode ter [destaque, botões e cartões](../write/blocks.md#montar-a-página-inicial). Se ele não existir, o manual abre na primeira página do menu.

## Ícone e cor da seção

Um ícone e uma cor ajudam o leitor a se localizar. Defina os dois no início do `index.md` da seção:

```md
---
icon: receipt
color: teal
---

# Notas fiscais
```

O ícone aparece no menu, nos cartões e nos resultados da busca. Use o nome de um [ícone do Lucide](https://lucide.dev/icons).

A cor é aplicada ao ícone, ao item ativo do menu e às páginas da seção. Estas já vêm prontas, com um tom para cada tema:

`violet`, `teal`, `pink`, `orange`, `green` e `slate`.

Se nenhuma servir, use a cor exata da sua marca. São aceitos valores em hex, `rgb()`, `hsl()` e `oklch()`:

```yaml
color: "#0f766e"
```

[!WARNING]
Escreva os valores em hex sempre entre aspas. Sem elas, o YAML interpreta o `#` como comentário, e a cor é ignorada.
[/WARNING]

Com uma cor só, o manual clareia ou escurece o tom em cada tema, se for preciso, para que os textos continuem legíveis. Para escolher os dois tons, informe primeiro o do tema claro e depois o do escuro. Eles são usados exatamente como você escreveu:

```yaml
color: ["#0f766e", "#2dd4bf"]
```

Vai usar a mesma cor em várias seções? [Dê um nome a ela](../style/appearance.md#cores-com-nome) na configuração.

Seções sem `color` usam a cor principal do manual. O mesmo acontece se o valor for inválido, e o `manual:build` avisa.

Se preferir uma cor só para o manual inteiro, desative as cores por seção na configuração:

```php
'section_colors' => false,
```

## Restringir uma seção

Para que só algumas pessoas vejam a seção, escreva `middleware` no `index.md` dela:

```yaml
middleware: auth
```

Quem não tem acesso nem fica sabendo que ela existe pelo menu ou pela busca. Veja as opções em [Controle de acesso](../connect/access.md#restringir-uma-seção).

## Ordem das páginas

Por padrão, as páginas ficam em ordem alfabética, com "Passo 2" antes de "Passo 10". Para definir a sua própria ordem, comece os nomes com um número e um ponto:

```
docs/manual
├── index.md
├── 1.notas/
│   ├── index.md
│   ├── 1.emitir-uma-nota.md
│   └── 2.cancelar-uma-nota.md
└── 2.clientes/
    └── cadastrar-um-cliente.md
```

Agora "Notas" vem antes de "Clientes". Os números não aparecem no menu nem na URL: `1.emitir-uma-nota.md` continua em `/manual/notas/emitir-uma-nota`. Você pode renumerar os arquivos quando quiser, já que [os links também ignoram os números](../write/links.md#link-para-outra-página).

Se preferir não renomear os arquivos, use `order` no início da página ou, para uma seção, no `index.md` dela:

```md
---
order: 1
---

# Notas fiscais
```

O `order` tem prioridade sobre o número do nome. Primeiro vêm os itens com posição definida e, depois, os demais, em ordem alfabética.

[!NOTE]
O número pode ter quantos dígitos você quiser. Zeros à esquerda são opcionais: `01.` e `1.` são a mesma posição, mas `01.` mantém a ordem também em lugares que listam os arquivos em ordem alfabética, como o GitHub.

Sem o ponto, o número faz parte do nome. Por isso, `404-erro.md` e `2024-relatorio.md` não são afetados.
[/NOTE]

## Sequência de leitura

No fim de cada página, os botões *Anterior* e *Próxima* seguem a ordem do menu e passam de uma seção para a outra. Isso permite ler o manual do início ao fim, como um curso, então vale a pena pensar na ordem com esse olhar. Páginas [ocultas](../write/page-settings.md#ocultar-uma-página) ficam fora da sequência.

## Dicas para escolher os nomes

- Dê às seções o nome do assunto que o usuário procura, como "Notas" e "Clientes", e não o nome dos módulos do código.
- Trate de uma tarefa por página e use no título as palavras que alguém buscaria: "Cancelar uma nota" em vez de "Módulo de cancelamento".
- Preencha a [`description`](../write/page-settings.md#descrição) de todas as páginas. Sem ela, os cartões mostram só o título.
