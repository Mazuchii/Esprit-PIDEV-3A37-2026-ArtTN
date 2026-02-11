# TODO: Modify User Entity for Nullable Fields

- [x] Update src/Entity/User.php to make nom, prenom, dateNaissance, and telephone fields nullable by adding 'nullable: true' to ORM\Column and removing NotBlank assertions.
- [ ] Run Doctrine migrations to update the database schema if required.
