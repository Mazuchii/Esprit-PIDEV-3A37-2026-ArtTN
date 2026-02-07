# TODO: Fix Entity Relations and Controller Errors

## Steps to Complete

- [ ] Add 'num' property to Commande entity with getter/setter
- [ ] Fix Produit entity: change property $commandeConfirme to $commandeConfirmes, update constructor
- [ ] Fix ProduitController: change query join to 'c.commandeConfirmes', change setDate to setDateCommande in addToCart and cart methods
- [ ] Run Doctrine migrations to update database schema
- [ ] Test the relations and functionality
