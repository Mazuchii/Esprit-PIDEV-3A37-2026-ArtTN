package edu.sponsor.services;

import edu.sponsor.entities.Pack;
import edu.sponsor.interfaces.IService;
import edu.sponsor.tools.MyConnection;

import java.sql.Connection;
import java.sql.DatabaseMetaData;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.util.ArrayList;
import java.util.List;

public class PackService implements IService<Pack> {

    private static boolean schemaVerified = false;
    private static boolean hasIdEvenementColumn = false;
    private static boolean hasEvenementIdColumn = false;

    private Connection getConnection() {
        Connection connection = MyConnection.getInstance().getCnx();
        if (connection == null) {
            System.err.println("Base de donnees indisponible: operation pack ignoree.");
            return null;
        }

        ensurePackSchema(connection);
        return connection;
    }

    private synchronized void ensurePackSchema(Connection connection) {
        if (schemaVerified) {
            return;
        }

        try {
            DatabaseMetaData metaData = connection.getMetaData();
            String catalog = connection.getCatalog();

            hasIdEvenementColumn = hasColumn(metaData, catalog, "pack", "id_evenement");
            hasEvenementIdColumn = hasColumn(metaData, catalog, "pack", "evenement_id");

            if (!hasIdEvenementColumn && !hasEvenementIdColumn) {
                try (Statement st = connection.createStatement()) {
                    st.executeUpdate("ALTER TABLE pack ADD COLUMN id_evenement INT NULL");
                    System.out.println("Colonne id_evenement ajoutee a la table pack");
                    hasIdEvenementColumn = true;
                }
            }

            if (hasIdEvenementColumn) {
                ensureIndex(connection, metaData, catalog, "pack", "idx_pack_id_evenement", "id_evenement");
                ensureForeignKey(connection, metaData, catalog, "pack", "fk_pack_evenement", "id_evenement");
            }

            if (hasEvenementIdColumn) {
                ensureIndex(connection, metaData, catalog, "pack", "idx_pack_evenement_id", "evenement_id");
                ensureForeignKey(connection, metaData, catalog, "pack", "fk_pack_evenement_legacy", "evenement_id");
            }

            schemaVerified = true;
        } catch (SQLException e) {
            System.err.println("Verification schema pack impossible: " + e.getMessage());
        }
    }

    private boolean hasColumn(DatabaseMetaData metaData, String catalog, String tableName, String columnName) throws SQLException {
        try (ResultSet columns = metaData.getColumns(catalog, null, tableName, columnName)) {
            return columns.next();
        }
    }

    private void ensureIndex(Connection connection, DatabaseMetaData metaData, String catalog, String tableName,
                             String indexName, String columnName) throws SQLException {
        boolean hasIndex = false;
        try (ResultSet indexes = metaData.getIndexInfo(catalog, null, tableName, false, false)) {
            while (indexes.next()) {
                String currentIndexName = indexes.getString("INDEX_NAME");
                if (indexName.equalsIgnoreCase(currentIndexName)) {
                    hasIndex = true;
                    break;
                }
            }
        }

        if (!hasIndex) {
            try (Statement st = connection.createStatement()) {
                st.executeUpdate("CREATE INDEX " + indexName + " ON " + tableName + "(" + columnName + ")");
            } catch (SQLException e) {
                System.err.println("Index " + columnName + " non cree: " + e.getMessage());
            }
        }
    }

    private void ensureForeignKey(Connection connection, DatabaseMetaData metaData, String catalog, String tableName,
                                  String fkName, String columnName) throws SQLException {
        boolean hasForeignKey = false;
        try (ResultSet importedKeys = metaData.getImportedKeys(catalog, null, tableName)) {
            while (importedKeys.next()) {
                String fkColumn = importedKeys.getString("FKCOLUMN_NAME");
                if (columnName.equalsIgnoreCase(fkColumn)) {
                    hasForeignKey = true;
                    break;
                }
            }
        }

        if (!hasForeignKey) {
            try (Statement st = connection.createStatement()) {
                st.executeUpdate(
                        "ALTER TABLE " + tableName + " " +
                        "ADD CONSTRAINT " + fkName + " " +
                        "FOREIGN KEY (" + columnName + ") REFERENCES evenement(id) " +
                        "ON UPDATE CASCADE ON DELETE SET NULL"
                );
            } catch (SQLException e) {
                System.err.println("Cle etrangere " + columnName + " non creee: " + e.getMessage());
            }
        }
    }

    @Override
    public void addEntity(Pack p) {
        String req = buildInsertQuery();
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return;
            }
            PreparedStatement pst = connection.prepareStatement(req);
            pst.setString(1, p.getNom());
            pst.setDouble(2, p.getMontant());
            pst.setString(3, p.getAvantages());

            int index = 4;
            if (hasIdEvenementColumn) {
                pst.setInt(index++, p.getEvenementId());
            }
            if (hasEvenementIdColumn) {
                pst.setInt(index, p.getEvenementId());
            }

            pst.executeUpdate();
            System.out.println("Pack ajoute avec succes");
        } catch (SQLException e) {
            System.err.println("Erreur addEntity: " + e.getMessage());
        }
    }

    public void deleteEntity(int id) {
        String req = "DELETE FROM pack WHERE id = ?";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return;
            }
            PreparedStatement pst = connection.prepareStatement(req);
            pst.setInt(1, id);
            pst.executeUpdate();
            System.out.println("Pack supprime avec succes");
        } catch (SQLException e) {
            System.err.println("Erreur deleteEntity: " + e.getMessage());
        }
    }

    @Override
    public void deleteEntity(Pack p) {
        deleteEntity(p.getId());
    }

    @Override
    public void updateEntity(int id, Pack p) {
        String req = buildUpdateQuery();
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return;
            }
            PreparedStatement pst = connection.prepareStatement(req);
            pst.setString(1, p.getNom());
            pst.setDouble(2, p.getMontant());
            pst.setString(3, p.getAvantages());

            int index = 4;
            if (hasIdEvenementColumn) {
                pst.setInt(index++, p.getEvenementId());
            }
            if (hasEvenementIdColumn) {
                pst.setInt(index++, p.getEvenementId());
            }
            pst.setInt(index, id);

            pst.executeUpdate();
            System.out.println("Pack mis a jour avec succes");
        } catch (SQLException e) {
            System.err.println("Erreur updateEntity: " + e.getMessage());
        }
    }

    @Override
    public List<Pack> getData() {
        List<Pack> data = new ArrayList<>();
        String req = "SELECT * FROM pack";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return data;
            }
            Statement st = connection.createStatement();
            ResultSet rs = st.executeQuery(req);
            while (rs.next()) {
                Pack p = new Pack();
                p.setId(rs.getInt("id"));
                p.setNom(rs.getString("nom"));
                p.setMontant(rs.getDouble("montant"));
                p.setAvantages(rs.getString("avantages"));
                if (hasEvenementIdColumn) {
                    p.setEvenementId(rs.getInt("evenement_id"));
                } else if (hasIdEvenementColumn) {
                    p.setEvenementId(rs.getInt("id_evenement"));
                }
                data.add(p);
            }
        } catch (SQLException e) {
            System.err.println("Erreur getData: " + e.getMessage());
        }
        return data;
    }

    public List<Pack> getDataByEvenementId(int evenementId) {
        List<Pack> data = new ArrayList<>();
        String evenementColumn = hasEvenementIdColumn ? "evenement_id" : "id_evenement";
        String req = "SELECT * FROM pack WHERE " + evenementColumn + " = ?";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return data;
            }
            PreparedStatement pst = connection.prepareStatement(req);
            pst.setInt(1, evenementId);
            ResultSet rs = pst.executeQuery();
            while (rs.next()) {
                Pack p = new Pack();
                p.setId(rs.getInt("id"));
                p.setNom(rs.getString("nom"));
                p.setMontant(rs.getDouble("montant"));
                p.setAvantages(rs.getString("avantages"));
                if (hasEvenementIdColumn) {
                    p.setEvenementId(rs.getInt("evenement_id"));
                } else if (hasIdEvenementColumn) {
                    p.setEvenementId(rs.getInt("id_evenement"));
                }
                data.add(p);
            }
        } catch (SQLException e) {
            System.err.println("Erreur getDataByEvenementId: " + e.getMessage());
        }
        return data;
    }

    public List<Pack> getDataByEvenementCategory(String categorie) {
        List<Pack> data = new ArrayList<>();
        String evenementColumn = hasEvenementIdColumn ? "evenement_id" : "id_evenement";
        String req = "SELECT p.* FROM pack p " +
                     "INNER JOIN evenement e ON p." + evenementColumn + " = e.id " +
                     "WHERE e.categorie = ? ORDER BY p.nom";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return data;
            }
            PreparedStatement pst = connection.prepareStatement(req);
            pst.setString(1, categorie);
            ResultSet rs = pst.executeQuery();
            while (rs.next()) {
                Pack p = new Pack();
                p.setId(rs.getInt("id"));
                p.setNom(rs.getString("nom"));
                p.setMontant(rs.getDouble("montant"));
                p.setAvantages(rs.getString("avantages"));
                if (hasEvenementIdColumn) {
                    p.setEvenementId(rs.getInt("evenement_id"));
                } else if (hasIdEvenementColumn) {
                    p.setEvenementId(rs.getInt("id_evenement"));
                }
                data.add(p);
            }
        } catch (SQLException e) {
            System.err.println("Erreur getDataByEvenementCategory: " + e.getMessage());
        }
        return data;
    }

    private String buildInsertQuery() {
        StringBuilder columns = new StringBuilder("INSERT INTO pack (nom, montant, avantages");
        StringBuilder values = new StringBuilder(" VALUES (?, ?, ?");

        if (hasIdEvenementColumn) {
            columns.append(", id_evenement");
            values.append(", ?");
        }
        if (hasEvenementIdColumn) {
            columns.append(", evenement_id");
            values.append(", ?");
        }

        columns.append(")");
        values.append(")");
        return columns + values.toString();
    }

    private String buildUpdateQuery() {
        StringBuilder req = new StringBuilder("UPDATE pack SET nom=?, montant=?, avantages=?");

        if (hasIdEvenementColumn) {
            req.append(", id_evenement=?");
        }
        if (hasEvenementIdColumn) {
            req.append(", evenement_id=?");
        }

        req.append(" WHERE id=?");
        return req.toString();
    }
}
