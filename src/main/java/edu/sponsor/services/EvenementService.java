package edu.sponsor.services;

import edu.sponsor.entities.Evenement;
import edu.sponsor.interfaces.IService;
import edu.sponsor.tools.MyConnection;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.sql.Timestamp;
import java.util.ArrayList;
import java.util.List;

public class EvenementService implements IService<Evenement> {

    private Connection getConnection() {
        Connection connection = MyConnection.getInstance().getCnx();
        if (connection == null) {
            System.err.println("Base de donnees indisponible: operation evenement ignoree.");
        }
        return connection;
    }

    @Override
    public void addEntity(Evenement evenement) {
        String requete = "INSERT INTO evenement " +
                "(titre, description, date_evenement, prix, nb_places, image, categorie, lieu, mots_cles, created_by_id, lat, lng, adresse) " +
                "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return;
            }
            PreparedStatement pst = connection.prepareStatement(requete);
            pst.setString(1, evenement.getTitre());
            pst.setString(2, evenement.getDescription());
            pst.setTimestamp(3, new Timestamp(evenement.getDateEvenement().getTime()));
            pst.setDouble(4, evenement.getPrix());
            pst.setInt(5, evenement.getNbPlaces());
            pst.setString(6, evenement.getImage());
            pst.setString(7, evenement.getCategorie());
            pst.setString(8, evenement.getLieu());
            pst.setString(9, evenement.getMotsCles());
            pst.setInt(10, evenement.getCreatedById());
            pst.setDouble(11, evenement.getLat());
            pst.setDouble(12, evenement.getLng());
            pst.setString(13, evenement.getAdresse());
            pst.executeUpdate();
            System.out.println("Evenement ajoute avec succes");
        } catch (SQLException e) {
            System.err.println("Erreur addEntity evenement: " + e.getMessage());
        }
    }

    public void deleteEntity(int id) {
        String requete = "DELETE FROM evenement WHERE id = ?";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return;
            }
            PreparedStatement pst = connection.prepareStatement(requete);
            pst.setInt(1, id);
            pst.executeUpdate();
            System.out.println("Evenement supprime avec succes");
        } catch (SQLException e) {
            System.err.println("Erreur deleteEntity evenement: " + e.getMessage());
        }
    }

    @Override
    public void deleteEntity(Evenement evenement) {
        deleteEntity(evenement.getId());
    }

    @Override
    public void updateEntity(int id, Evenement evenement) {
        String requete = "UPDATE evenement SET titre=?, description=?, date_evenement=?, prix=?, nb_places=?, image=?, categorie=?, lieu=?, mots_cles=?, created_by_id=?, lat=?, lng=?, adresse=? WHERE id=?";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return;
            }
            PreparedStatement pst = connection.prepareStatement(requete);
            pst.setString(1, evenement.getTitre());
            pst.setString(2, evenement.getDescription());
            pst.setTimestamp(3, new Timestamp(evenement.getDateEvenement().getTime()));
            pst.setDouble(4, evenement.getPrix());
            pst.setInt(5, evenement.getNbPlaces());
            pst.setString(6, evenement.getImage());
            pst.setString(7, evenement.getCategorie());
            pst.setString(8, evenement.getLieu());
            pst.setString(9, evenement.getMotsCles());
            pst.setInt(10, evenement.getCreatedById());
            pst.setDouble(11, evenement.getLat());
            pst.setDouble(12, evenement.getLng());
            pst.setString(13, evenement.getAdresse());
            pst.setInt(14, id);
            pst.executeUpdate();
            System.out.println("Evenement mis a jour avec succes");
        } catch (SQLException e) {
            System.err.println("Erreur updateEntity evenement: " + e.getMessage());
        }
    }

    @Override
    public List<Evenement> getData() {
        List<Evenement> data = new ArrayList<>();
        String requete = "SELECT * FROM evenement ORDER BY date_evenement ASC";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return data;
            }
            Statement st = connection.createStatement();
            ResultSet rs = st.executeQuery(requete);
            while (rs.next()) {
                data.add(mapRow(rs));
            }
        } catch (SQLException e) {
            System.err.println("Erreur getData evenement: " + e.getMessage());
        }
        return data;
    }

    public Evenement getById(int id) {
        String requete = "SELECT * FROM evenement WHERE id = ?";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return null;
            }
            PreparedStatement pst = connection.prepareStatement(requete);
            pst.setInt(1, id);
            ResultSet rs = pst.executeQuery();
            if (rs.next()) {
                return mapRow(rs);
            }
        } catch (SQLException e) {
            System.err.println("Erreur getById evenement: " + e.getMessage());
        }
        return null;
    }

    public boolean existsById(int id) {
        String requete = "SELECT COUNT(*) FROM evenement WHERE id = ?";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return false;
            }
            PreparedStatement pst = connection.prepareStatement(requete);
            pst.setInt(1, id);
            ResultSet rs = pst.executeQuery();
            if (rs.next()) {
                return rs.getInt(1) > 0;
            }
        } catch (SQLException e) {
            System.err.println("Erreur existsById evenement: " + e.getMessage());
        }
        return false;
    }

    public List<String> getAllCategories() {
        List<String> categories = new ArrayList<>();
        String requete = "SELECT DISTINCT categorie FROM evenement WHERE categorie IS NOT NULL AND categorie != '' ORDER BY categorie";
        try {
            Connection connection = getConnection();
            if (connection == null) {
                return categories;
            }
            Statement st = connection.createStatement();
            ResultSet rs = st.executeQuery(requete);
            while (rs.next()) {
                categories.add(rs.getString("categorie"));
            }
        } catch (SQLException e) {
            System.err.println("Erreur getAllCategories: " + e.getMessage());
        }
        return categories;
    }

    private Evenement mapRow(ResultSet rs) throws SQLException {
        Evenement evenement = new Evenement();
        evenement.setId(rs.getInt("id"));
        evenement.setTitre(rs.getString("titre"));
        evenement.setDescription(rs.getString("description"));
        evenement.setDateEvenement(rs.getTimestamp("date_evenement"));
        evenement.setPrix(rs.getDouble("prix"));
        evenement.setNbPlaces(rs.getInt("nb_places"));
        evenement.setImage(rs.getString("image"));
        evenement.setCategorie(rs.getString("categorie"));
        evenement.setLieu(rs.getString("lieu"));
        evenement.setMotsCles(rs.getString("mots_cles"));
        evenement.setCreatedById(rs.getInt("created_by_id"));
        evenement.setLat(rs.getDouble("lat"));
        evenement.setLng(rs.getDouble("lng"));
        evenement.setAdresse(rs.getString("adresse"));
        return evenement;
    }
}
