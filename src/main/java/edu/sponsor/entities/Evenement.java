package edu.sponsor.entities;

import java.util.Date;

public class Evenement {

    private int id;
    private String titre;
    private String description;
    private Date dateEvenement;
    private double prix;
    private int nbPlaces;
    private String image;
    private String categorie;
    private String lieu;
    private String motsCles;
    private int createdById;
    private double lat;
    private double lng;
    private String adresse;

    public Evenement() {
    }

    public Evenement(int id, String titre, String description, Date dateEvenement, double prix,
                     int nbPlaces, String image, String categorie, String lieu, String motsCles,
                     int createdById, double lat, double lng, String adresse) {
        this.id = id;
        this.titre = titre;
        this.description = description;
        this.dateEvenement = dateEvenement;
        this.prix = prix;
        this.nbPlaces = nbPlaces;
        this.image = image;
        this.categorie = categorie;
        this.lieu = lieu;
        this.motsCles = motsCles;
        this.createdById = createdById;
        this.lat = lat;
        this.lng = lng;
        this.adresse = adresse;
    }

    public Evenement(String titre, String description, Date dateEvenement, double prix,
                     int nbPlaces, String image, String categorie, String lieu, String motsCles,
                     int createdById, double lat, double lng, String adresse) {
        this.titre = titre;
        this.description = description;
        this.dateEvenement = dateEvenement;
        this.prix = prix;
        this.nbPlaces = nbPlaces;
        this.image = image;
        this.categorie = categorie;
        this.lieu = lieu;
        this.motsCles = motsCles;
        this.createdById = createdById;
        this.lat = lat;
        this.lng = lng;
        this.adresse = adresse;
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public String getTitre() {
        return titre;
    }

    public void setTitre(String titre) {
        this.titre = titre;
    }

    public String getDescription() {
        return description;
    }

    public void setDescription(String description) {
        this.description = description;
    }

    public Date getDateEvenement() {
        return dateEvenement;
    }

    public void setDateEvenement(Date dateEvenement) {
        this.dateEvenement = dateEvenement;
    }

    public double getPrix() {
        return prix;
    }

    public void setPrix(double prix) {
        this.prix = prix;
    }

    public int getNbPlaces() {
        return nbPlaces;
    }

    public void setNbPlaces(int nbPlaces) {
        this.nbPlaces = nbPlaces;
    }

    public String getImage() {
        return image;
    }

    public void setImage(String image) {
        this.image = image;
    }

    public String getCategorie() {
        return categorie;
    }

    public void setCategorie(String categorie) {
        this.categorie = categorie;
    }

    public String getLieu() {
        return lieu;
    }

    public void setLieu(String lieu) {
        this.lieu = lieu;
    }

    public String getMotsCles() {
        return motsCles;
    }

    public void setMotsCles(String motsCles) {
        this.motsCles = motsCles;
    }

    public int getCreatedById() {
        return createdById;
    }

    public void setCreatedById(int createdById) {
        this.createdById = createdById;
    }

    public double getLat() {
        return lat;
    }

    public void setLat(double lat) {
        this.lat = lat;
    }

    public double getLng() {
        return lng;
    }

    public void setLng(double lng) {
        this.lng = lng;
    }

    public String getAdresse() {
        return adresse;
    }

    public void setAdresse(String adresse) {
        this.adresse = adresse;
    }

    @Override
    public String toString() {
        return "Evenement{" +
                "id=" + id +
                ", titre='" + titre + '\'' +
                ", dateEvenement=" + dateEvenement +
                ", categorie='" + categorie + '\'' +
                ", lieu='" + lieu + '\'' +
                '}';
    }
}
