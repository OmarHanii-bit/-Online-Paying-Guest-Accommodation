package com.opga.web;

import com.opga.repository.UserRepository;
import com.opga.service.ListingService;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;

@Controller
public class HomeController {

    private final ListingService listingService;
    private final UserRepository userRepository;

    public HomeController(ListingService listingService, UserRepository userRepository) {
        this.listingService = listingService;
        this.userRepository = userRepository;
    }

    @GetMapping("/")
    public String home(Model model) {
        model.addAttribute("latest", listingService.latestCards(6));
        model.addAttribute("availableCount", listingService.activeListings());
        model.addAttribute("memberCount", userRepository.count());
        return "home";
    }
}
