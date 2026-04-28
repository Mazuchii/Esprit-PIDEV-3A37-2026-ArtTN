import edu.sponsor.entities.Sponsor;
import edu.sponsor.services.SponsorService;

import org.junit.jupiter.api.Assertions;
import org.junit.jupiter.api.BeforeAll;
import org.junit.jupiter.api.MethodOrderer;
import org.junit.jupiter.api.Order;
import org.junit.jupiter.api.Test;
import org.junit.jupiter.api.TestMethodOrder;

import java.util.Date;
import java.util.List;

@TestMethodOrder(MethodOrderer.OrderAnnotation.class)
public class ServiceSponsorTest {

    static int id;
    static SponsorService ss;
    static Sponsor s;

    @BeforeAll
    static void init() {
        ss = new SponsorService();
        s = new Sponsor();
    }

    // ✅ TEST AJOUT
    @Order(1)
    @Test
    public void testerAjout() {

        s.setNom("TechNova");
        s.setDescription("Sponsor IT");
        s.setType("Gold");
        s.setLogoUrl("logo.png");
        s.setEmail("contact@tech.com");
        s.setTelephone("12345678");
        s.setSiteWeb("www.tech.com");
        s.setAdresse("Tunis");
        s.setDateCreation(new Date());
        s.setStatus("active");

        ss.addEntity(s);

        List<Sponsor> sponsors = ss.getData();

        Sponsor sponsorAjout = sponsors.stream()
                .filter(sp -> sp.getNom().equals(s.getNom())
                        && sp.getEmail().equals(s.getEmail()))
                .findFirst()
                .orElse(new Sponsor());

        if (sponsorAjout.getId() != 0) {
            id = sponsorAjout.getId();
            s.setId(id); // 🔥 important pour update
        }

        Assertions.assertTrue(sponsorAjout.getId() != 0);
    }

    // 🔄 TEST UPDATE
    @Order(2)
    @Test
    public void testerModification() {

        s.setNom("TechNova Updated");

        ss.updateEntity(s.getId(), s);

        List<Sponsor> sponsors = ss.getData();

        boolean sponsorModif = sponsors.stream()
                .anyMatch(sp -> sp.getNom().equals("TechNova Updated"));

        Assertions.assertTrue(sponsorModif);
    }
}