---
description: Exemplos prontos para copiar em qualquer página do manual.
---

# Como escrever páginas

Cada arquivo `.md` é uma página e cada pasta é uma seção do menu. Para criar uma página:

```bash
php artisan manual:make "guia/Emissão de notas"
```

## Dados da página

O bloco no topo do arquivo é opcional:

```yaml
---
description: Resumo de uma linha, exibido na página e na busca.
order: 2
---
```

O título vem do primeiro `# Título` do texto. `order` define a posição no menu. Outra opção é começar o nome do arquivo ou da pasta com um número e um ponto, como em `1.instalacao.md`: o número não aparece no endereço. Sem nenhum dos dois, a ordem é alfabética. Com `hidden: true`, a página sai do menu e da busca, mas continua acessível pelo endereço.

## Links e imagens

Aponte para o arquivo, e o manual cuida do endereço:

```md
[Início](../index.md)
[Links e imagens](como-escrever.md#links-e-imagens)
```

Coloque as imagens na pasta `_images`. O texto entre aspas vira a legenda:

```md
![Tela de login](@image/login.png "Tela de login")
```

Se o nome tiver espaços, coloque o endereço entre `<` e `>`:

```md
![Tela de login](<@image/tela de login.png>)
```

## Avisos

```md
> [!WARNING]
> Esta ação não pode ser desfeita.
```

> [!WARNING]
> Esta ação não pode ser desfeita.

Também existem `NOTE`, `TIP`, `IMPORTANT` e `CAUTION`.

## Tabelas e tarefas

| Campo    | Obrigatório |
| -------- | :---------: |
| Nome     |     sim     |
| Telefone |     não     |

- [x] Tarefa concluída
- [ ] Tarefa pendente
