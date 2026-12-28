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

Para saber o que mostrar no menu e na busca, o pacote também consulta esses middlewares nas outras páginas do manual. Por isso, prefira os que só verificam o acesso. Um que grave no banco a cada chamada, por exemplo, gravaria também quando o menu é montado. Os limites de tentativas, como `throttle`, só contam ao abrir a página.

O middleware também não deve depender da URL nem mudar algo que valha para o resto da aplicação, porque, nessa consulta, a URL é a da página aberta. Se ele decide pelo endereço, pode responder uma coisa no menu e outra na página. Páginas com `signed` nunca aparecem no menu nem na busca.

## Conferir as regras

O `manual:build` lista os middlewares das seções e das páginas, com a quantidade de páginas em cada caso, e avisa se algum nome não existe:

```
Pages with the middleware "auth, can:ler-notas": 6
```

Na dúvida, o acesso é negado. Se o nome estiver errado ou o arquivo tiver um erro, a seção fica fechada para todos até você corrigir. Em manuais com [vários idiomas](../organize/languages.md), a regra de um arquivo vale para o mesmo arquivo nos outros idiomas e para as traduções que abrem na mesma URL.

## O que é protegido

- **As páginas e a busca.** O arquivo da busca só leva o que aquele leitor pode abrir.
- **As imagens e os [arquivos para baixar](../write/links.md#arquivos-para-baixar)**, pelas regras do manual inteiro, na configuração ou no `index.md` da raiz. As de uma seção não se aplicam a elas, porque as pastas `_images` e `_files` são comuns a todas as páginas: quem descobrir a URL de um arquivo consegue abri-lo. Se eles também são sigilosos, restrinja o manual inteiro.

Os arquivos CSS e JavaScript do pacote são sempre públicos, mas não contêm nada do seu manual.

[!CAUTION]
O campo [`hidden`](../write/page-settings.md#ocultar-uma-página) não protege nada. Ele só tira a página do menu e da busca: quem tiver a URL ainda consegue abri-la.
[/CAUTION]
