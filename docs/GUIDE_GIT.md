# Guide Git de l'équipe TERRAQ

Règle : **une seule branche par membre** (`membre/<prenom-nom>` = son module), et tout arrive dans `main` par une **pull request** fusionnée avec un **merge commit**.
`main` est protégée : un `git push` direct sur `main` est refusé par GitHub.

## Les branches de l'équipe

Le dépôt contient seulement `main` et ces 7 branches. On ne crée pas d'autre branche (`module/...`, `feat/...`, `fix/...`) : tout le travail d'un membre se fait sur la sienne.

| Membre | Branche | Module |
|--------|---------|--------|
| Rayen Chihaoui | `membre/rayen-chihaoui` | `exploitations` |
| Mohamed Ali Selmi | `membre/mohamed-ali-selmi` | `pratiques` |
| Ahmed Mhadhbi | `membre/ahmed-mhadhbi` | `recoltes` |
| Amen Lachiheb | `membre/amen-lachiheb` | `location` |
| Rayen Rabie | `membre/rayen-rabie` | `catalogue` |
| Ala Ben Salah | `membre/ala-ben-salah` | `boutique` et intégration |
| Narto7 | `membre/narto7` | `blog` |

Le module `utilisateurs` est commun à toute l'équipe : on prévient les autres avant de le modifier.

**Pour déposer son module dans le MVC unique : [`GUIDE_INTEGRATION.md`](GUIDE_INTEGRATION.md).**

## 1. Une seule fois, sur votre PC

```bash
git config --global user.name "Prénom Nom"
git config --global user.email "l-adresse-de-votre-compte-github"
git clone https://github.com/elaa46/Esprit-PIWEB-2A8-2027-Terraq.git
cd Esprit-PIWEB-2A8-2027-Terraq
git switch membre/<prenom-nom>        # votre branche, ex : membre/ahmed-mhadhbi
```

Votre branche n'existe pas encore ? Créez-la depuis `main` :

```bash
git switch main
git pull
git switch -c membre/<prenom-nom>
git push -u origin membre/<prenom-nom>
```

## 2. À chaque séance

```bash
git switch membre/<prenom-nom>
git pull origin main                  # récupérer le travail déjà fusionné des autres
# ... travailler sur les fichiers de SON module ...
git add <fichiers>
git commit -m "feat(recoltes): filtre des récoltes par saison"
git push
```

Au moins **un commit par séance**. Message en français : `feat(module): ...`, `fix(module): ...`, `docs: ...`.

## 3. Quand une fonctionnalité marche : la pull request

1. Tester le portail et son module dans XAMPP.
2. Sur GitHub : **Pull requests → New pull request**, base `main` ← compare `membre/<prenom-nom>`.
3. Titre : comme un commit (`feat(recoltes): filtre par saison`). Description : ce qui a été fait et comment le tester.
4. Un autre membre relit la PR, puis on fusionne avec **« Create a merge commit »** (jamais « Squash » ni « Rebase » : les commits de chacun doivent rester visibles).

## 4. Interdits

- `git push --force`, `git rebase` d'une branche déjà poussée, squash ;
- supprimer `main`, une branche `membre/...` ou un commit (après une fusion, ne pas cliquer sur « Delete branch » : la branche sert encore) ;
- « Add files via upload » et les fichiers `.zip` (ils écrasaient des fichiers à la racine).

L'historique Git est notre preuve de qui a fait quoi pour la validation.
