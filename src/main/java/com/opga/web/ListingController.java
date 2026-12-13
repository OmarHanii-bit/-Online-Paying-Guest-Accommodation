package com.opga.web;

import com.opga.domain.Listing;
import com.opga.domain.SavedSearch;
import com.opga.i18n.MessageService;
import com.opga.security.AppUserPrincipal;
import com.opga.service.ListingService;
import com.opga.service.SavedSearchService;
import com.opga.service.StorageService;
import com.opga.service.exception.BusinessException;
import com.opga.service.exception.ForbiddenException;
import com.opga.web.form.ListingForm;
import com.opga.web.form.RatingForm;
import com.opga.web.form.SavedSearchForm;
import com.opga.web.form.SearchForm;
import com.opga.web.view.ListingDetailView;
import jakarta.validation.Valid;
import org.springframework.data.domain.Page;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.validation.BindingResult;
import org.springframework.web.bind.annotation.*;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;
import org.springframework.web.util.UriComponentsBuilder;

import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

@Controller
@RequestMapping("/listings")
public class ListingController {

    private final ListingService listingService;
    private final SavedSearchService savedSearchService;
    private final MessageService messages;

    public ListingController(ListingService listingService, SavedSearchService savedSearchService,
                             MessageService messages) {
        this.listingService = listingService;
        this.savedSearchService = savedSearchService;
        this.messages = messages;
    }

    @GetMapping
    public String index(@ModelAttribute("filters") SearchForm filters, Model model) {
        List<String> errors = filters.normalise();
        Page<com.opga.web.view.ListingCard> page = listingService.search(filters);
        model.addAttribute("page", page);
        model.addAttribute("filterErrors", errors.stream().map(messages::t).toList());
        model.addAttribute("savedSearchForm", new SavedSearchForm());
        return "listings/index";
    }

    @GetMapping("/{id}")
    public String show(@PathVariable Long id,
                       @AuthenticationPrincipal AppUserPrincipal principal,
                       Model model) {
        ListingDetailView detail = listingService.detail(id,
                principal == null ? null : principal.id(),
                principal != null && principal.admin());
        model.addAttribute("detail", detail);
        model.addAttribute("listing", detail.listing());
        return "listings/show";
    }

    @GetMapping("/new")
    public String createForm(Model model) {
        model.addAttribute("form", new ListingForm());
        model.addAttribute("listing", null);
        model.addAttribute("existingPhotos", List.of());
        return "listings/form";
    }

    @PostMapping("/new")
    public String create(@AuthenticationPrincipal AppUserPrincipal principal,
                         @Valid @ModelAttribute("form") ListingForm form,
                         BindingResult bindingResult,
                         Model model,
                         RedirectAttributes redirect) {
        validateEnums(form, bindingResult);
        if (bindingResult.hasErrors()) {
            model.addAttribute("listing", null);
            model.addAttribute("existingPhotos", List.of());
            return "listings/form";
        }
        try {
            Listing listing = listingService.create(principal.id(), form);
            redirect.addFlashAttribute("success", messages.t("Accommodation created."));
            return "redirect:/listings/" + listing.getId();
        } catch (BusinessException | StorageService.UploadException exception) {
            model.addAttribute("formError", messages.t(exception.getMessage()));
            model.addAttribute("listing", null);
            model.addAttribute("existingPhotos", List.of());
            return "listings/form";
        }
    }

    @GetMapping("/{id}/edit")
    public String editForm(@PathVariable Long id,
                           @AuthenticationPrincipal AppUserPrincipal principal,
                           Model model) {
        Listing listing = listingService.findVisible(id);
        if (!listing.getOwner().getId().equals(principal.id())) {
            throw new com.opga.service.exception.ForbiddenException("That accommodation is not yours.");
        }
        model.addAttribute("form", formOf(listing));
        model.addAttribute("listing", listing);
        model.addAttribute("existingPhotos", listing.getPhotos().stream()
                .map(photo -> photo.getFileName()).toList());
        return "listings/form";
    }

    @PostMapping("/{id}/edit")
    public String edit(@PathVariable Long id,
                       @AuthenticationPrincipal AppUserPrincipal principal,
                       @Valid @ModelAttribute("form") ListingForm form,
                       BindingResult bindingResult,
                       Model model,
                       RedirectAttributes redirect) {
        validateEnums(form, bindingResult);
        Listing existing = listingService.findVisible(id);
        if (bindingResult.hasErrors()) {
            model.addAttribute("listing", existing);
            model.addAttribute("existingPhotos", existing.getPhotos().stream()
                    .map(photo -> photo.getFileName()).toList());
            return "listings/form";
        }
        try {
            listingService.update(id, principal.id(), form);
            redirect.addFlashAttribute("success", messages.t("Accommodation saved."));
            return "redirect:/listings/" + id;
        } catch (BusinessException | StorageService.UploadException exception) {
            model.addAttribute("formError", messages.t(exception.getMessage()));
            model.addAttribute("listing", existing);
            model.addAttribute("existingPhotos", existing.getPhotos().stream()
                    .map(photo -> photo.getFileName()).toList());
            return "listings/form";
        }
    }

    @PostMapping("/{id}/status")
    public String status(@PathVariable Long id,
                         @RequestParam String status,
                         @AuthenticationPrincipal AppUserPrincipal principal,
                         RedirectAttributes redirect) {
        try {
            listingService.changeStatus(id, principal.id(), status);
            redirect.addFlashAttribute("success", messages.t("Listing status updated."));
        } catch (BusinessException exception) {
            redirect.addFlashAttribute("error", messages.t(exception.getMessage()));
        }
        return "redirect:/my-listings";
    }

    @PostMapping("/{id}/delete")
    public String delete(@PathVariable Long id,
                         @AuthenticationPrincipal AppUserPrincipal principal,
                         RedirectAttributes redirect) {
        listingService.deleteOwned(id, principal.id());
        redirect.addFlashAttribute("success", messages.t("Accommodation deleted."));
        return "redirect:/my-listings";
    }

    @PostMapping("/{id}/interest")
    public String interest(@PathVariable Long id,
                           @AuthenticationPrincipal AppUserPrincipal principal,
                           RedirectAttributes redirect) {
        try {
            listingService.addInterest(id, principal.id());
            redirect.addFlashAttribute("success",
                    messages.t("Your interest has been recorded. Owner contact details are now available."));
        } catch (BusinessException | ForbiddenException exception) {
            redirect.addFlashAttribute("error", messages.t(exception.getMessage()));
        }
        return "redirect:/listings/" + id;
    }

    @PostMapping("/{id}/ratings")
    public String rate(@PathVariable Long id,
                       @AuthenticationPrincipal AppUserPrincipal principal,
                       @Valid @ModelAttribute RatingForm ratingForm,
                       BindingResult bindingResult,
                       RedirectAttributes redirect) {
        if (bindingResult.hasErrors()) {
            redirect.addFlashAttribute("error",
                    bindingResult.getFieldErrors().get(0).getDefaultMessage());
            return "redirect:/listings/" + id;
        }
        listingService.rate(id, principal.id(), ratingForm.getListingScore(), ratingForm.getOwnerScore());
        redirect.addFlashAttribute("success", messages.t("Your ratings have been saved."));
        return "redirect:/listings/" + id;
    }

    @GetMapping("/mine")
    public String mine() {
        return "redirect:/my-listings";
    }

    private ListingForm formOf(Listing listing) {
        ListingForm form = new ListingForm();
        form.setTitle(listing.getTitle());
        form.setDescription(listing.getDescription());
        form.setPrice(listing.getPrice());
        form.setCurrency(listing.getCurrency().name());
        form.setArea(listing.getArea());
        form.setAddress(listing.getAddress());
        form.setRoomType(listing.getRoomType().name());
        form.setStatus(listing.getStatus().name());
        return form;
    }

    private void validateEnums(ListingForm form, BindingResult bindingResult) {
        if (!SearchForm.CURRENCIES.contains(form.getCurrency())) {
            bindingResult.rejectValue("currency", "error", messages.t("Select a valid currency."));
        }
        if (!List.of("PRIVATE", "SHARED", "STUDIO").contains(
                form.getRoomType() == null ? "" : form.getRoomType().toUpperCase(Locale.ROOT))) {
            bindingResult.rejectValue("roomType", "error", messages.t("Select a valid room type."));
        }
    }

    // ------------------------------------------------------------- saved searches

    @PostMapping("/searches")
    public String saveSearch(@AuthenticationPrincipal AppUserPrincipal principal,
                             @ModelAttribute SavedSearchForm form,
                             RedirectAttributes redirect) {
        try {
            SavedSearch saved = savedSearchService.save(principal.id(), form);
            redirect.addFlashAttribute("success",
                    messages.t("Search saved as \"%1$s\".", saved.getLabel()));
            UriComponentsBuilder builder = UriComponentsBuilder.fromPath("/listings");
            if (!saved.getArea().isBlank()) {
                builder.queryParam("area", saved.getArea());
            }
            if (!saved.getRoomType().isBlank()) {
                builder.queryParam("roomType", saved.getRoomType());
            }
            if (!saved.getCurrency().isBlank()) {
                builder.queryParam("currency", saved.getCurrency());
            }
            if (saved.getMinPrice() != null) {
                builder.queryParam("minPrice", saved.getMinPrice().toPlainString());
            }
            if (saved.getMaxPrice() != null) {
                builder.queryParam("maxPrice", saved.getMaxPrice().toPlainString());
            }
            return "redirect:" + builder.build().toUriString();
        } catch (BusinessException exception) {
            redirect.addFlashAttribute("error", messages.t(exception.getMessage()));
            return "redirect:/listings";
        }
    }

    @PostMapping("/searches/{id}/delete")
    public String removeSearch(@PathVariable Long id,
                               @AuthenticationPrincipal AppUserPrincipal principal,
                               RedirectAttributes redirect) {
        if (savedSearchService.remove(id, principal.id())) {
            redirect.addFlashAttribute("success", messages.t("Saved search removed."));
        }
        return "redirect:/settings#saved-searches";
    }
}
