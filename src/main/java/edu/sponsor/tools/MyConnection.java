package edu.sponsor.tools;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.SQLException;


public class MyConnection {
    private static MyConnection instance;
    private final String url = "jdbc:mysql://localhost:3306/art_db?connectTimeout=3000&socketTimeout=5000&serverTimezone=UTC";
    private final String login = "root";
    private final String pwd = "";
    private Connection cnx;

    public MyConnection() {
        try {
            cnx = DriverManager.getConnection(url, login, pwd);
            System.out.println("Connection established");
        } catch (SQLException e) {
            System.err.println("Impossible de se connecter a la base de donnees: " + e.getMessage());
            cnx = null;
        }
    }

    public Connection getCnx() {
        return cnx;
    }

    public boolean isConnected() {
        return cnx != null;
    }

    public static MyConnection getInstance() {
        if (instance == null) {
            instance = new MyConnection();
        }
        return instance;
    }
}
